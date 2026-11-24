<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Keep one canonical decision value so every dashboard counts the same rows.
     */
    public function up(): void
    {
        DB::table('workshop_evaluations')
            ->whereIn('final_decision', ['PASS', 'FAIL'])
            ->update(['final_decision' => DB::raw('LOWER(final_decision)')]);
    }

    public function down(): void
    {
        // Canonical values are already correct; there is nothing to restore.
    }
};
