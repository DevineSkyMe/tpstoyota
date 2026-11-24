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
                'description' => 'Angkatan pertama program pengembangan TPS-G tahun 2026.',
                'status' => 'completed',
                'created_at' => '2026-09-20 09:34:16',
                'updated_at' => '2026-09-20 09:34:16',
            ],
            [
                'id' => 2,
                'name' => 'Batch 2',
                'year' => 2026,
                'description' => 'Angkatan kedua program pengembangan TPS-G tahun 2026.',
                'status' => 'ongoing',
                'created_at' => '2026-09-20 09:34:16',
                'updated_at' => '2026-09-20 09:34:16',
            ],
        ]);
    }
}
