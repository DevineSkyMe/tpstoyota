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
        $participant = WorkshopParticipant::findOrFail($validated['participant_id']);

        abort_unless((int) $participant->workshop_id === (int) $workshop->id, 404);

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
        abort_unless((int) $grade->material_id === (int) $material->id, 404);

        return redirect()->route('workshop-materials.show', [$workshop, $material]);
    }

    public function edit(Workshop $workshop, WorkshopMaterial $material, MaterialGrade $grade): View
    {
        $this->ensureBelongsToWorkshop($workshop, $material);
        abort_unless((int) $grade->material_id === (int) $material->id, 404);

        $grade->load('participant.employee');

        return view('material-grades.edit', compact('workshop', 'material', 'grade'));
    }

    public function update(Request $request, Workshop $workshop, WorkshopMaterial $material, MaterialGrade $grade): RedirectResponse
    {
        $this->ensureBelongsToWorkshop($workshop, $material);
        abort_unless((int) $grade->material_id === (int) $material->id, 404);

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
        abort_unless((int) $grade->material_id === (int) $material->id, 404);

        $grade->delete();

        return redirect()->route('workshop-materials.show', [$workshop, $material])
            ->with('success', 'Nilai berhasil dihapus.');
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
        abort_unless((int) $material->workshop_id === (int) $workshop->id, 404);
    }
}
