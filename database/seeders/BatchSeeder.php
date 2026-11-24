<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BatchSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('batches')->truncate();

        DB::table('batches')->insert([
            [
                'id' => 1,
                'name' => 'Batch 1',
                'year' => 2026,
                'location' => 'Toyota Learning Center (TLC) Karawang',
                'quota' => 25,
                'start_date' => '2026-07-20',
                'end_date' => '2026-07-25',
                'description' => 'Angkatan pertama program pengembangan TPS-G tahun 2026.',
                'status' => 'completed',
                'created_at' => '2026-09-20 09:34:16',
                'updated_at' => '2026-09-20 09:34:16',
            ],
            [
                'id' => 2,
                'name' => 'Batch 2',
                'year' => 2026,
                'location' => 'Sunter Training Center Room TPS-1',
                'quota' => 30,
                'start_date' => '2026-11-28',
                'end_date' => '2026-12-03',
                'description' => 'Angkatan kedua program pengembangan TPS-G tahun 2026.',
                'status' => 'ongoing',
                'created_at' => '2026-09-20 09:34:16',
                'updated_at' => '2026-09-20 09:34:16',
            ],
        ]);
    }
}
