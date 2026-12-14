<?php

namespace App\Http\Controllers;

use App\Models\MaterialGrade;
use App\Models\Workshop;
use App\Models\WorkshopMaterial;
use App\Models\WorkshopParticipant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MaterialGradeController extends Controller
{
    public function index(Workshop $workshop, WorkshopMaterial $material): RedirectResponse
    {
        return redirect()->route('workshop-materials.show', [$workshop, $material]);
    }

    /**
     * Form for OMDD to score one participant on one material. Admin is read-only.
     */
    public function create(Workshop $workshop, WorkshopMaterial $material): View
    {
        $this->ensureBelongsToWorkshop($workshop, $material);

        $participants = $workshop->participants()
            ->with('employee')
            ->join('employees', 'workshop_participants.employee_id', '=', 'employees.id')
            ->where('employees.status', 'active')
            ->whereHas('employee', fn ($e) => $e->excludeOmddDivision())
            ->whereNotIn('workshop_participants.id', $material->grades()->select('participant_id'))
            ->orderBy('employees.name')
            ->orderBy('workshop_participants.id')
            ->select('workshop_participants.*')
            ->get();

        $participantOptions = $participants->map(fn ($participant): array => [
            'id' => $participant->id,
            'label' => $participant->employee?->name ?? 'Karyawan dihapus',
            'meta' => trim(($participant->employee?->username ?? '').' '.($participant->employee?->current_tps_level ?? '')),
        ])->values()->all();

        return view('material-grades.create', compact('workshop', 'material', 'participants', 'participantOptions'));
    }

    public function store(Request $request, Workshop $workshop, WorkshopMaterial $material): RedirectResponse
    {
        $this->ensureBelongsToWorkshop($workshop, $material);

        $validated = $this->validateGrade($request, $material);
        $participant = WorkshopParticipant::with('employee.division')->findOrFail($validated['participant_id']);

        abort_unless((int) $participant->workshop_id === (int) $workshop->id, 404, 'Peserta tidak terdaftar pada workshop ini.');

        if ($participant->employee?->status !== 'active' || $participant->employee?->isOmddDivision()) {
            return back()->with('error', 'Peserta ini berstatus nonaktif atau berasal dari divisi OMDD (pengajar) sehingga tidak dapat dinilai.');
        }

        MaterialGrade::create([
            'material_id' => $material->id,
            'participant_id' => $participant->id,
            'employee_id' => $participant->employee_id,
            'score' => $validated['score'],
            'notes' => $validated['notes'] ?? null,
            'graded_by' => $request->user()->id,
            'graded_at' => now(),
        ]);

        return redirect()->route('workshop-materials.show', [$workshop, $material])
            ->with('success', "Nilai {$participant->employee->name} untuk materi {$material->title} tersimpan.");
    }

    public function show(Workshop $workshop, WorkshopMaterial $material, MaterialGrade $grade): RedirectResponse
    {
        $this->ensureBelongsToWorkshop($workshop, $material);
        abort_unless((int) $grade->material_id === (int) $material->id, 404, 'Data nilai tidak sesuai dengan materi yang dipilih.');

        return redirect()->route('workshop-materials.show', [$workshop, $material]);
    }

    public function edit(Workshop $workshop, WorkshopMaterial $material, MaterialGrade $grade): View
    {
        $this->ensureBelongsToWorkshop($workshop, $material);
        abort_unless((int) $grade->material_id === (int) $material->id, 404, 'Data nilai tidak sesuai dengan materi yang dipilih.');

        $grade->load('participant.employee');

        return view('material-grades.edit', compact('workshop', 'material', 'grade'));
    }

    public function update(Request $request, Workshop $workshop, WorkshopMaterial $material, MaterialGrade $grade): RedirectResponse
    {
        $this->ensureBelongsToWorkshop($workshop, $material);
        abort_unless((int) $grade->material_id === (int) $material->id, 404, 'Data nilai tidak sesuai dengan materi yang dipilih.');

        $validated = $this->validateGrade($request, $material, $grade->id, true);
        unset($validated['participant_id']);

        $grade->update([
            'score' => $validated['score'],
            'notes' => $validated['notes'] ?? null,
            'graded_by' => $request->user()->id,
            'graded_at' => now(),
        ]);

        return redirect()->route('workshop-materials.show', [$workshop, $material])
            ->with('success', "Nilai {$grade->participant->employee->name} berhasil diperbarui.");
    }

    public function destroy(Workshop $workshop, WorkshopMaterial $material, MaterialGrade $grade): RedirectResponse
    {
        $this->ensureBelongsToWorkshop($workshop, $material);
        abort_unless((int) $grade->material_id === (int) $material->id, 404, 'Data nilai tidak sesuai dengan materi yang dipilih.');

        $grade->delete();

        return redirect()->route('workshop-materials.show', [$workshop, $material])
            ->with('success', 'Nilai berhasil dihapus.');
    }

    /**
     * Save or update all material grades for one participant in a single form submission.
     */
    public function bulkSave(Request $request, Workshop $workshop): RedirectResponse
    {
        $validated = $request->validate([
            'participant_id' => ['required', 'integer', 'exists:workshop_participants,id'],
            'grades' => ['required', 'array'],
            'grades.*.score' => ['nullable', 'numeric', 'decimal:0,1', 'min:0.1', 'max:3'],
            'grades.*.notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $participant = WorkshopParticipant::with('employee.division')->findOrFail($validated['participant_id']);
        abort_unless((int) $participant->workshop_id === (int) $workshop->id, 404, 'Peserta tidak terdaftar pada workshop ini.');

        if ($participant->employee?->status !== 'active' || $participant->employee?->isOmddDivision()) {
            return back()->with('error', 'Peserta ini berstatus nonaktif atau berasal dari divisi OMDD (pengajar) sehingga nilainya tidak dapat disimpan.');
        }

        $validMaterialIds = $workshop->materials()->pluck('id')->all();
        $existingGrades = MaterialGrade::where('participant_id', $participant->id)
            ->whereIn('material_id', $validMaterialIds)
            ->get()
            ->keyBy('material_id');

        $savedCount = 0;
        $deletedCount = 0;

        foreach ($validated['grades'] as $materialId => $entry) {
            $materialId = (int) $materialId;
            if (! in_array($materialId, $validMaterialIds, true)) {
                continue;
            }

            $score = $entry['score'] ?? null;
            $notes = isset($entry['notes']) && trim((string) $entry['notes']) !== ''
                ? trim((string) $entry['notes'])
                : null;

            if ($score !== null && $score !== '') {
                MaterialGrade::updateOrCreate(
                    [
                        'material_id' => $materialId,
                        'participant_id' => $participant->id,
                    ],
                    [
                        'employee_id' => $participant->employee_id,
                        'score' => $score,
                        'notes' => $notes,
                        'graded_by' => $request->user()->id,
                        'graded_at' => now(),
                    ]
                );
                $savedCount++;
            } elseif ($existingGrades->has($materialId)) {
                $existingGrades->get($materialId)->delete();
                $deletedCount++;
            }
        }

        $name = $participant->employee?->name ?? 'Peserta';
        $message = $savedCount > 0
            ? "Nilai {$name} ({$savedCount} materi) berhasil disimpan."
            : ($deletedCount > 0
                ? "Nilai {$name} berhasil dihapus."
                : "Tidak ada nilai yang berubah untuk {$name}.");

        return redirect()->route('workshops.show', [
            'workshop' => $workshop,
            'participant_id' => $participant->id,
        ])->with('success', $message);
    }

    private function validateGrade(Request $request, WorkshopMaterial $material, ?int $ignoreId = null, bool $isUpdate = false): array
    {
        return $request->validate([
            'participant_id' => [
                $isUpdate ? 'sometimes' : 'required',
                'exists:workshop_participants,id',
                Rule::unique('material_grades', 'participant_id')
                    ->where('material_id', $material->id)
                    ->ignore($ignoreId),
            ],
            'score' => ['required', 'numeric', 'decimal:0,1', 'min:0.1', 'max:3'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    private function ensureBelongsToWorkshop(Workshop $workshop, WorkshopMaterial $material): void
    {
        abort_unless((int) $material->workshop_id === (int) $workshop->id, 404, 'Materi tidak ditemukan pada workshop ini.');
    }
}
