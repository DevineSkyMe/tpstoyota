<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Material scores use a 0.1 - 3.0 scale in 0.1 steps instead of 1 - 5.
     */
    public function up(): void
    {
        Schema::table('material_grades', function (Blueprint $table) {
            $table->decimal('score', 3, 1)->unsigned()->change();
        });

        // Spread the old 1-5 values evenly across the new range, keeping 0.1
        // steps and using both endpoints (1 -> 0.1, 5 -> 3.0).
        DB::table('material_grades')->update([
            'score' => DB::raw('ROUND(0.1 + (score - 1) * 0.725, 1)'),
        ]);
    }

    public function down(): void
    {
        DB::table('material_grades')->update([
            'score' => DB::raw('LEAST(5, GREATEST(1, CEIL(score / 0.6)))'),
        ]);

        Schema::table('material_grades', function (Blueprint $table) {
            $table->unsignedTinyInteger('score')->change();
        });
    }
};
