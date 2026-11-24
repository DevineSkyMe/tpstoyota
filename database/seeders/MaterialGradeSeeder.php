<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MaterialGradeSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('material_grades')->truncate();

        $participants = DB::table('workshop_participants')->orderBy('id')->get();
        $grades = [];
        $id = 1;

        foreach ($participants as $participant) {
            $materials = DB::table('workshop_materials')
                ->where('workshop_id', $participant->workshop_id)
                ->orderBy('sort_order')
                ->get();

            foreach ($materials as $index => $material) {
                $grades[] = [
                    'id' => $id++,
                    'material_id' => $material->id,
                    'participant_id' => $participant->id,
                    'employee_id' => $participant->employee_id,
                    'score' => (15 + (($participant->id + $index) % 16)) / 10,
                    'notes' => null,
                    'graded_by' => 4,
                    'graded_at' => '2026-09-20 09:34:20',
                    'created_at' => '2026-09-20 09:34:20',
                    'updated_at' => '2026-09-20 09:34:20',
                ];
            }
        }

        if ($grades !== []) {
            DB::table('material_grades')->insert($grades);
        }
    }
}
