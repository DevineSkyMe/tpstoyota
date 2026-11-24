<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One score per participant per material.
     */
    public function up(): void
    {
        Schema::create('material_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained('workshop_materials')->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained('workshop_participants')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->unsignedTinyInteger('score');
            $table->text('notes')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('user_accounts')->nullOnDelete();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();

            $table->unique(['material_id', 'participant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_grades');
    }
};
