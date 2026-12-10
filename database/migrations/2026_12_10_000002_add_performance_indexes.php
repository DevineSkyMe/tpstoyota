<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addIndexSafely('employees', ['current_tps_level', 'status'], 'idx_employees_level_status');
        $this->addIndexSafely('employees', ['plant_id', 'current_tps_level'], 'idx_employees_plant_level');
        $this->addIndexSafely('employees', ['status', 'retirement_year'], 'idx_employees_status_retire');

        $this->addIndexSafely('activity_plans', ['employee_id', 'status'], 'idx_act_plans_emp_status');
        $this->addIndexSafely('activity_plans', ['status'], 'idx_act_plans_status');
        if (Schema::hasColumn('activity_plans', 'pillar')) {
            $this->addIndexSafely('activity_plans', ['pillar'], 'idx_act_plans_pillar');
        }

        $this->addIndexSafely('activity_progress', ['activity_plan_id', 'approval_status'], 'idx_act_progress_plan_status');
        $this->addIndexSafely('messages', ['receiver_id', 'is_read'], 'idx_messages_receiver_read');
    }

    public function down(): void
    {
        $this->dropIndexSafely('employees', 'idx_employees_level_status');
        $this->dropIndexSafely('employees', 'idx_employees_plant_level');
        $this->dropIndexSafely('employees', 'idx_employees_status_retire');
        $this->dropIndexSafely('activity_plans', 'idx_act_plans_emp_status');
        $this->dropIndexSafely('activity_plans', 'idx_act_plans_status');
        $this->dropIndexSafely('activity_plans', 'idx_act_plans_pillar');
        $this->dropIndexSafely('activity_progress', 'idx_act_progress_plan_status');
        $this->dropIndexSafely('messages', 'idx_messages_receiver_read');
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function addIndexSafely(string $table, array $columns, string $name): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        try {
            Schema::table($table, function (Blueprint $blueprint) use ($columns, $name) {
                $blueprint->index($columns, $name);
            });
        } catch (\Throwable) {
            // Index already exists on this database.
        }
    }

    private function dropIndexSafely(string $table, string $name): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        try {
            Schema::table($table, function (Blueprint $blueprint) use ($name) {
                $blueprint->dropIndex($name);
            });
        } catch (\Throwable) {
            // Index does not exist.
        }
    }
};
