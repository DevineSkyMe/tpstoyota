<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A batch now carries its own training period, shared by all workshops.
     */
    public function up(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
        });

        // Existing batches inherit the span of the workshops already in them.
        foreach (DB::table('batches')->orderBy('id')->pluck('id') as $batchId) {
            $startDate = DB::table('workshops')->where('batch_id', $batchId)->min('start_date');
            $endDate = DB::table('workshops')->where('batch_id', $batchId)->max('end_date');

            if ($startDate !== null || $endDate !== null) {
                DB::table('batches')->where('id', $batchId)->update([
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->dropColumn(['start_date', 'end_date']);
        });
    }
};
