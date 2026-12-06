<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kaizen_savings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_plan_id')->unique()->constrained('activity_plans')->cascadeOnDelete();
            $table->string('saving_category', 40)->default('manpower');
            $table->text('calculation_basis')->nullable();
            $table->unsignedBigInteger('target_annual_saving')->default(0);
            $table->unsignedBigInteger('before_cost_monthly')->nullable();
            $table->unsignedBigInteger('after_cost_monthly')->nullable();
            $table->unsignedBigInteger('monthly_saving')->default(0);
            $table->unsignedBigInteger('annualized_saving')->default(0);
            $table->unsignedBigInteger('implementation_cost')->default(0);
            $table->bigInteger('net_saving')->default(0);
            $table->string('evidence_path', 255)->nullable();
            $table->string('status', 20)->default('estimated')->index();
            $table->foreignId('submitted_by')->nullable()->constrained('user_accounts')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('user_accounts')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verifier_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kaizen_savings');
    }
};
