<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BatchParticipantSeeder extends Seeder
{
    /**
     * Derive the batch roster from the existing workshop participants so demo
     * data reflects the new batch-level hierarchy.
     */
    public function run(): void
    {
        DB::table('batch_participants')->truncate();

        $rows = DB::table('workshop_participants')
            ->join('workshops', 'workshop_participants.workshop_id', '=', 'workshops.id')
            ->whereNotNull('workshops.batch_id')
            ->select(
                'workshops.batch_id',
                'workshop_participants.employee_id',
                'workshop_participants.confirmed_by'
            )
            ->distinct()
            ->get();

        foreach ($rows as $row) {
            DB::table('batch_participants')->insertOrIgnore([
                'batch_id' => $row->batch_id,
                'employee_id' => $row->employee_id,
                'added_by' => $row->confirmed_by,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
