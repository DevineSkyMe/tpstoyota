<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Replace the integer `workshops.batch` column with a real batches relation.
     */
    public function up(): void
    {
        Schema::table('workshops', function (Blueprint $table) {
            $table->foreignId('batch_id')->nullable()->after('year')->constrained('batches')->nullOnDelete();
        });

        $pairs = DB::table('workshops')
            ->select('year', 'batch')
            ->distinct()
            ->orderBy('year')
            ->orderBy('batch')
            ->get();

        foreach ($pairs as $pair) {
            $name = 'Batch '.$pair->batch;

            $batchId = DB::table('batches')->insertGetId([
                'name' => $name,
                'year' => $pair->year,
                'status' => 'completed',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('workshops')
                ->where('year', $pair->year)
                ->where('batch', $pair->batch)
                ->update(['batch_id' => $batchId]);
        }

        Schema::table('workshops', function (Blueprint $table) {
            $table->dropColumn('batch');
        });
    }

    public function down(): void
    {
        Schema::table('workshops', function (Blueprint $table) {
            $table->integer('batch')->nullable()->after('year');
        });

        DB::table('workshops')->orderBy('id')->chunkById(100, function ($workshops) {
            foreach ($workshops as $workshop) {
                $batch = $workshop->batch_id
                    ? DB::table('batches')->where('id', $workshop->batch_id)->first()
                    : null;

                if (! $batch) {
                    continue;
                }

                $number = (int) filter_var($batch->name, FILTER_SANITIZE_NUMBER_INT);

                DB::table('workshops')->where('id', $workshop->id)->update([
                    'batch' => $number > 0 ? $number : 1,
                    'year' => $batch->year,
                ]);
            }
        });

        Schema::table('workshops', function (Blueprint $table) {
            $table->dropForeign(['batch_id']);
            $table->dropColumn('batch_id');
        });
    }
};
