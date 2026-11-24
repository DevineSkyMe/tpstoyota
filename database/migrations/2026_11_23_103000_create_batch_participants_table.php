<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Batch-level roster. Every participant here is automatically enrolled in
     * all workshops of the batch, including workshops created later.
     */
    public function up(): void
    {
        Schema::create('batch_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('batches')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('added_by')->nullable()->constrained('user_accounts')->nullOnDelete();
            $table->timestamps();

            $table->unique(['batch_id', 'employee_id']);
        });

        // Preserve the existing demo data as the initial batch roster.
        $rows = DB::table('workshop_participants')
            ->join('workshops', 'workshop_participants.workshop_id', '=', 'workshops.id')
            ->whereNotNull('workshops.batch_id')
            ->select(
                'workshops.batch_id',
                'workshop_participants.employee_id',
                'workshop_participants.confirmed_by'
            )
            ->distinct()
            ->get();

        foreach ($rows as $row) {
            DB::table('batch_participants')->insertOrIgnore([
                'batch_id' => $row->batch_id,
                'employee_id' => $row->employee_id,
                'added_by' => $row->confirmed_by,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_participants');
    }
};
