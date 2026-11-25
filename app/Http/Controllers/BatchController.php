<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class BatchController extends Controller
{
    /**
     * List every OMDD intake batch.
     */
    public function index(Request $request): View
    {
        $query = Batch::withCount(['workshops', 'participants']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('year', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('from_tps_level', 'like', "%{$search}%")
                    ->orWhere('target_tps_level', 'like', "%{$search}%");
            });
        }

        $levelFlow = $request->input('level_flow');
        if (is_string($levelFlow) && str_contains($levelFlow, '->')) {
            [$from, $to] = array_pad(explode('->', $levelFlow, 2), 2, null);
            if ($from && $to) {
                $query->where('from_tps_level', $from)
                    ->where('target_tps_level', $to);
            }
        }

        $sort = $request->input('sort', 'latest');
        if ($sort === 'level') {
            $query->orderByRaw("CASE from_tps_level WHEN 'KP1' THEN 1 WHEN 'Advance' THEN 2 WHEN 'KP3' THEN 3 ELSE 9 END")
                ->orderByRaw("CASE target_tps_level WHEN 'Advance' THEN 1 WHEN 'KP3' THEN 2 WHEN 'KP4' THEN 3 ELSE 9 END")
                ->orderByDesc('year')
                ->orderByDesc('id');
        } else {
            $query->orderByDesc('year')->orderByDesc('id');
        }

        $batches = $query->paginate(9)->withQueryString();
        $levelProgressions = Batch::levelProgressions();

        return view('batches.index', compact('batches', 'levelProgressions', 'levelFlow', 'sort'));
    }

    public function create(): View
    {
        return view('batches.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateBatch($request);

        $batch = Batch::create($validated);

        return redirect()->route('batches.show', $batch)
            ->with('success', "Batch {$batch->name} berhasil dibuat.");
    }

    public function show(Batch $batch): View
    {
        $batch->loadCount(['workshops', 'participants']);
        $batch->load([
            'participants' => fn ($q) => $q->with(['plant', 'department'])->orderBy('name')->orderBy('id'),
            'workshops' => fn ($q) => $q->withCount(['participants', 'materials'])
                ->orderBy('start_date')
                ->orderBy('id'),
        ]);

        // Urutkan peserta sesuai tangga TPS: KP1 -> Advance -> KP3 -> KP4.
        $sortedParticipants = $batch->participants
            ->sortBy(fn (Employee $employee): array => [
                Batch::tpsLevelOrder($employee->normalizedTpsLevel()),
                mb_strtolower($employee->name),
            ])
            ->values();
        $batch->setRelation('participants', $sortedParticipants);

        $rosterIds = $batch->participants->pluck('id');

        // Single aggregate query: average material grade score per participant in this batch.
        $participantScores = $rosterIds->isNotEmpty()
            ? DB::table('material_grades as mg')
                ->join('workshop_materials as wm', 'mg.material_id', '=', 'wm.id')
                ->join('workshops as w', 'wm.workshop_id', '=', 'w.id')
                ->where('w.batch_id', $batch->id)
                ->whereIn('mg.employee_id', $rosterIds)
                ->groupBy('mg.employee_id')
                ->selectRaw('mg.employee_id, ROUND(AVG(mg.score), 1) as avg_score, COUNT(mg.id) as grade_count')
                ->get()
                ->keyBy('employee_id')
            : collect();

        $eligibleEmployees = Employee::with('department')
            ->where('status', 'active')
            ->whereNotIn('id', $rosterIds)
            ->orderBy('name')
            ->get()
            ->filter(fn (Employee $employee): bool => $batch->matchesEmployeeLevel($employee))
            ->sortBy(fn (Employee $employee): array => [
                Batch::tpsLevelOrder($employee->normalizedTpsLevel()),
                mb_strtolower($employee->name),
            ])
            ->values();

        $eligibleEmployeeOptions = $eligibleEmployees->map(fn (Employee $employee): array => [
            'id' => $employee->id,
            'label' => $employee->name,
            'meta' => collect([
                $employee->username,
                $employee->normalizedTpsLevel() ?? $employee->current_tps_level,
                $employee->position,
                $employee->department?->name,
            ])->filter()->implode(' • '),
        ])->values()->all();

        return view('batches.show', compact(
            'batch',
            'participantScores',
            'eligibleEmployees',
            'eligibleEmployeeOptions'
        ));
    }

    public function edit(Batch $batch): View
    {
        return view('batches.edit', compact('batch'));
    }

    public function update(Request $request, Batch $batch): RedirectResponse
    {
        $validated = $this->validateBatch($request);

        $yearChanged = (int) $validated['year'] !== (int) $batch->year;
        $batch->update($validated);

        if ($yearChanged) {
            $batch->workshops()->update(['year' => $batch->year]);
        }

        return redirect()->route('batches.show', $batch)
            ->with('success', "Batch {$batch->name} berhasil diperbarui.");
    }

    public function destroy(Batch $batch): RedirectResponse
    {
        $name = $batch->name;

        // Workshop and all of its dependent records are removed with the batch.
        foreach ($batch->workshops as $workshop) {
            $workshop->delete();
        }

        $batch->delete();

        return redirect()->route('batches.index')
            ->with('success', "Batch {$name} beserta workshop di dalamnya berhasil dihapus.");
    }

    /**
     * Validate batch payload including optional TPS level progression (KP1 -> Advance -> KP3 -> KP4).
     */
    private function validateBatch(Request $request): array
    {
        $fromLevels = array_slice(Employee::TPS_LEVELS, 0, -1);
        $targetLevels = array_slice(Employee::TPS_LEVELS, 1);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'from_tps_level' => ['nullable', 'in:'.implode(',', $fromLevels)],
            'target_tps_level' => ['nullable', 'in:'.implode(',', $targetLevels)],
            'location' => ['nullable', 'string', 'max:150'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:500'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'in:draft,scheduled,ongoing,completed'],
        ]);

        $validator->after(function ($validator) use ($request): void {
            $from = $request->input('from_tps_level') ?: null;
            $target = $request->input('target_tps_level') ?: null;

            if ($from !== null && $target === null) {
                $validator->errors()->add('target_tps_level', 'Pilih level tujuan jika level asal sudah dipilih.');

                return;
            }

            if ($target !== null && $from === null) {
                $validator->errors()->add('from_tps_level', 'Pilih level asal jika level tujuan sudah dipilih.');

                return;
            }

            if ($from !== null && $target !== null && Batch::tpsLevelOrder($target) <= Batch::tpsLevelOrder($from)) {
                $validator->errors()->add('target_tps_level', 'Level tujuan harus lebih tinggi mengikuti urutan KP1 → Advance → KP3 → KP4.');
            }
        });

        return $validator->validate();
    }
}
