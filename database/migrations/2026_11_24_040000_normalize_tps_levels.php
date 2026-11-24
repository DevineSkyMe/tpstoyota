<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * KP2 was removed from the TPS ladder. Its position is now named Advance,
     * while the existing Advance label is preserved.
     */
    public function up(): void
    {
        $legacyLevels = ['KP 2', 'KP2', 'TPS KP 2', 'TPS KP2'];

        foreach ($legacyLevels as $from) {
            DB::table('employees')
                ->where('current_tps_level', $from)
                ->update(['current_tps_level' => 'Advance']);

            DB::table('employees')
                ->where('previous_tps_level', $from)
                ->update(['previous_tps_level' => 'Advance']);

            DB::table('workshop_candidates')
                ->where('target_tps_level', $from)
                ->update(['target_tps_level' => 'Advance']);
        }
    }

    public function down(): void
    {
        // Legacy KP2 data is intentionally not restored.
    }
};
