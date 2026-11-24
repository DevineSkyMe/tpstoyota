<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Location and capacity belong to the batch, not to each workshop.
     */
    public function up(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->string('location', 150)->nullable();
            $table->unsignedInteger('quota')->nullable();
        });

        // Keep existing demo data meaningful: carry the first known venue and
        // capacity from a batch's workshops into the batch itself.
        foreach (DB::table('batches')->orderBy('id')->pluck('id') as $batchId) {
            $location = DB::table('workshops')
                ->where('batch_id', $batchId)
                ->whereNotNull('location')
                ->orderBy('id')
                ->value('location');

            $quota = DB::table('workshops')
                ->where('batch_id', $batchId)
                ->whereNotNull('quota')
                ->orderBy('id')
                ->value('quota');

            if ($location !== null || $quota !== null) {
                DB::table('batches')->where('id', $batchId)->update([
                    'location' => $location,
                    'quota' => $quota,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->dropColumn(['location', 'quota']);
        });
    }
};
