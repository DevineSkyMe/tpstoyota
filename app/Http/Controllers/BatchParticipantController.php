<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\BatchParticipant;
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
        abort_unless((int) $participant->batch_id === (int) $batch->id, 404);

        $name = $participant->employee?->name ?? 'Peserta';
        $employeeId = $participant->employee_id;

        $enrolments = WorkshopParticipant::whereIn('workshop_id', $batch->workshops()->pluck('id'))
            ->where('employee_id', $employeeId)
            ->get();

        if ($enrolments->contains(fn (WorkshopParticipant $enrolment) => $enrolment->grades()->exists() || $enrolment->evidences()->exists())) {
            return back()->with('error', "Peserta {$name} sudah memiliki nilai atau bukti kehadiran dan tidak dapat dikeluarkan.");
        }

        DB::transaction(function () use ($batch, $participant, $employeeId): void {
            $participant->delete();
            $batch->removeParticipant($employeeId);
        });

        return back()->with('success', "Peserta {$name} dikeluarkan dari batch dan semua workshop.");
    }
}
