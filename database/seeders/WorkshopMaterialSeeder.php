<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WorkshopMaterialSeeder extends Seeder
{
    public function run(): void
    {
        // material_grades references this table, so MySQL needs FK checks off while truncating.
        Schema::disableForeignKeyConstraints();
        DB::table('workshop_materials')->truncate();
        Schema::enableForeignKeyConstraints();

        $materials = [];
        $id = 1;

        foreach ([1, 2] as $workshopId) {
            foreach ([
                ['Pengenalan TPS & Toyota Way', 'Fondasi pemahaman budaya dan prinsip TPS.'],
                ['Value Stream Mapping', 'Memetakan alur nilai dan mengidentifikasi pemborosan.'],
                ['Standardized Work', 'Menyusun kerja standar dan disiplin proses.'],
                ['5 Why & Problem Solving', 'Teknik akar penyebab dan tindakan perbaikan.'],
            ] as $index => $material) {
                $materials[] = [
                    'id' => $id++,
                    'workshop_id' => $workshopId,
                    'title' => $material[0],
                    'description' => $material[1],
                    'week_no' => $index + 1,
                    'link_url' => null,
                    'file_path' => null,
                    'sort_order' => $index + 1,
                    'created_at' => '2026-09-20 09:34:19',
                    'updated_at' => '2026-09-20 09:34:19',
                ];
            }
        }

        DB::table('workshop_materials')->insert($materials);
    }
}
