<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\BatchParticipant;
use App\Models\Employee;
use App\Models\WorkshopParticipant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BatchParticipantController extends Controller
{
    /**
     * Add an employee to the batch roster and enrol them in every workshop.
     */
    public function store(Request $request, Batch $batch): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => [
                'required',
                'exists:employees,id',
                Rule::unique('batch_participants', 'employee_id')->where('batch_id', $batch->id),
            ],
        ]);

        $employee = Employee::with('division')->findOrFail($validated['employee_id']);

        if ($employee->status !== 'active') {
            return back()
                ->withErrors([
                    'employee_id' => "Karyawan {$employee->name} berstatus nonaktif/keluar dan tidak dapat ditambahkan ke batch.",
                ])
                ->withInput();
        }

        if ($employee->isOmddDivision()) {
            return back()
                ->withErrors([
                    'employee_id' => "Karyawan {$employee->name} berasal dari divisi OMDD (pengajar) sehingga tidak dapat didaftarkan sebagai peserta batch.",
                ])
                ->withInput();
        }

        if (! $batch->matchesEmployeeLevel($employee)) {
            $currentLevel = $employee->normalizedTpsLevel() ?? ($employee->current_tps_level ?: 'Belum ada');

            return back()
                ->withErrors([
                    'employee_id' => "Karyawan {$employee->name} berada di level {$currentLevel}, sedangkan batch ini khusus untuk level {$batch->from_tps_level} → {$batch->target_tps_level}.",
                ])
                ->withInput();
        }

        DB::transaction(function () use ($batch, $validated, $request): void {
            BatchParticipant::create([
                'batch_id' => $batch->id,
                'employee_id' => $validated['employee_id'],
                'added_by' => $request->user()->id,
            ]);

            $batch->syncRosterToWorkshops($request->user()->id);
        });

        $employee = $batch->participants()->findOrFail($validated['employee_id']);

        return back()->with('success', "Peserta {$employee->name} ditambahkan ke batch dan semua workshop.");
    }

    /**
     * Remove an employee from the batch roster and from all of its workshops.
     */
    public function destroy(Batch $batch, BatchParticipant $participant): RedirectResponse
    {
        abort_unless((int) $participant->batch_id === (int) $batch->id, 404, 'Peserta tidak ditemukan di dalam batch ini.');

        $name = $participant->employee?->name ?? 'Peserta';
        $employeeId = $participant->employee_id;

        $workshopIds = $batch->workshops()->pluck('id');

        $hasGradesOrEvidence = $workshopIds->isNotEmpty() && WorkshopParticipant::whereIn('workshop_id', $workshopIds)
            ->where('employee_id', $employeeId)
            ->where(fn ($q) => $q->whereHas('grades')->orWhereHas('evidences'))
            ->exists();

        if ($hasGradesOrEvidence) {
            return back()->with('error', "Peserta {$name} sudah memiliki nilai atau bukti kehadiran dan tidak dapat dikeluarkan.");
        }

        DB::transaction(function () use ($batch, $participant, $employeeId): void {
            $participant->delete();
            $batch->removeParticipant($employeeId);
        });

        return back()->with('success', "Peserta {$name} dikeluarkan dari batch dan semua workshop.");
    }

    /**
     * Record OMDD's pass/fail graduation decision for a participant in this batch.
     */
    public function decide(Request $request, Batch $batch, BatchParticipant $participant): RedirectResponse
    {
        abort_unless((int) $participant->batch_id === (int) $batch->id, 404, 'Peserta tidak ditemukan di dalam batch ini.');

        $validated = $request->validate([
            'decision' => ['required', 'in:pass,fail,pending'],
            'decision_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $employee = $participant->employee?->loadMissing('division');

        if (! $employee || $employee->status !== 'active') {
            return back()->with('error', 'Peserta ini berstatus nonaktif/keluar sehingga keputusan kelulusan tidak dapat diubah.');
        }

        if ($employee->isOmddDivision()) {
            return back()->with('error', 'Karyawan divisi OMDD (pengajar) tidak termasuk peserta batch.');
        }

        $previousDecision = $participant->decision;
        $decision = $validated['decision'];

        DB::transaction(function () use ($batch, $participant, $employee, $previousDecision, $decision, $validated, $request): void {
            if ($decision === 'pending') {
                $participant->update([
                    'decision' => null,
                    'decision_notes' => null,
                    'decided_by' => null,
                    'decided_at' => null,
                ]);

                return;
            }

            $participant->update([
                'decision' => $decision,
                'decision_notes' => $validated['decision_notes'] ?? $participant->decision_notes,
                'decided_by' => $request->user()->id,
                'decided_at' => now(),
            ]);

            if ($decision === 'pass' && $previousDecision !== 'pass' && $employee) {
                $this->promoteEmployeeForBatch($batch, $employee);
            }
        });

        $name = $employee?->name ?? 'Peserta';
        $message = match ($decision) {
            'pass' => "Keputusan kelulusan {$name} disimpan: LULUS.",
            'fail' => "Keputusan kelulusan {$name} disimpan: TIDAK LULUS.",
            default => "Keputusan kelulusan {$name} direset.",
        };

        return back()->with('success', $message);
    }

    private function promoteEmployeeForBatch(Batch $batch, Employee $employee): void
    {
        if ($batch->target_tps_level !== null) {
            $currentOrder = Batch::tpsLevelOrder($employee->normalizedTpsLevel());
            $targetOrder = Batch::tpsLevelOrder($batch->target_tps_level);

            if ($currentOrder < $targetOrder) {
                $employee->previous_tps_level = $employee->current_tps_level;
                $employee->current_tps_level = $batch->target_tps_level;
                $employee->tahun_lulus_saat_ini = (int) date('Y');
                $employee->save();
            }

            return;
        }

        $employee->promoteToNextLevel();
    }
}
