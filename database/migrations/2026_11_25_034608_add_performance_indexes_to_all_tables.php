<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Performance indexes migration.
 *
 * Goals: bring every high-traffic filter, FK join, and ORDER BY column down to
 * O(log N) look-ups. Each index is guarded by a ->skipIfExists() / hasIndex()
 * check so the migration is idempotent and safe to re-run.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ------------------------------------------------------------------ //
        // employees                                                            //
        // ------------------------------------------------------------------ //
        Schema::table('employees', function (Blueprint $table) {
            // Full-text / LIKE search on name and ORDER BY name
            if (! $this->hasIndex('employees', 'employees_name_index')) {
                $table->index('name', 'employees_name_index');
            }
            // Filter by plant, department, division (FK joins + WHERE)
            if (! $this->hasIndex('employees', 'employees_plant_id_index')) {
                $table->index('plant_id', 'employees_plant_id_index');
            }
            if (! $this->hasIndex('employees', 'employees_department_id_index')) {
                $table->index('department_id', 'employees_department_id_index');
            }
            if (! $this->hasIndex('employees', 'employees_division_id_index')) {
                $table->index('division_id', 'employees_division_id_index');
            }
            // TPS level filter + COUNT aggregates
            if (! $this->hasIndex('employees', 'employees_level_status_index')) {
                $table->index(['current_tps_level', 'status'], 'employees_level_status_index');
            }
            // Status-only filter (active/inactive)
            if (! $this->hasIndex('employees', 'employees_status_index')) {
                $table->index('status', 'employees_status_index');
            }
        });

        // ------------------------------------------------------------------ //
        // activity_plans                                                       //
        // ------------------------------------------------------------------ //
        Schema::table('activity_plans', function (Blueprint $table) {
            if (! $this->hasIndex('activity_plans', 'activity_plans_employee_id_index')) {
                $table->index('employee_id', 'activity_plans_employee_id_index');
            }
            if (! $this->hasIndex('activity_plans', 'activity_plans_status_index')) {
                $table->index('status', 'activity_plans_status_index');
            }
            if (! $this->hasIndex('activity_plans', 'activity_plans_created_at_index')) {
                $table->index('created_at', 'activity_plans_created_at_index');
            }
        });

        // ------------------------------------------------------------------ //
        // activity_progress                                                    //
        // ------------------------------------------------------------------ //
        Schema::table('activity_progress', function (Blueprint $table) {
            if (! $this->hasIndex('activity_progress', 'activity_progress_plan_status_index')) {
                $table->index(['activity_plan_id', 'approval_status'], 'activity_progress_plan_status_index');
            }
        });

        // ------------------------------------------------------------------ //
        // workshops                                                            //
        // ------------------------------------------------------------------ //
        Schema::table('workshops', function (Blueprint $table) {
            if (! $this->hasIndex('workshops', 'workshops_batch_id_index')) {
                $table->index('batch_id', 'workshops_batch_id_index');
            }
            if (! $this->hasIndex('workshops', 'workshops_status_index')) {
                $table->index('status', 'workshops_status_index');
            }
            if (! $this->hasIndex('workshops', 'workshops_start_date_index')) {
                $table->index('start_date', 'workshops_start_date_index');
            }
        });

        // ------------------------------------------------------------------ //
        // workshop_participants                                                 //
        // ------------------------------------------------------------------ //
        Schema::table('workshop_participants', function (Blueprint $table) {
            // Unique index already on (workshop_id, employee_id).
            // Add standalone employee_id for radarChartData() and profile queries.
            if (! $this->hasIndex('workshop_participants', 'workshop_participants_employee_id_index')) {
                $table->index('employee_id', 'workshop_participants_employee_id_index');
            }
        });

        // ------------------------------------------------------------------ //
        // workshop_evaluations                                                  //
        // ------------------------------------------------------------------ //
        Schema::table('workshop_evaluations', function (Blueprint $table) {
            if (! $this->hasIndex('workshop_evaluations', 'workshop_evaluations_employee_id_index')) {
                $table->index('employee_id', 'workshop_evaluations_employee_id_index');
            }
            if (! $this->hasIndex('workshop_evaluations', 'workshop_evaluations_workshop_id_index')) {
                $table->index('workshop_id', 'workshop_evaluations_workshop_id_index');
            }
            if (! $this->hasIndex('workshop_evaluations', 'workshop_evaluations_decision_index')) {
                $table->index('final_decision', 'workshop_evaluations_decision_index');
            }
        });

        // ------------------------------------------------------------------ //
        // workshop_materials                                                    //
        // ------------------------------------------------------------------ //
        Schema::table('workshop_materials', function (Blueprint $table) {
            if (! $this->hasIndex('workshop_materials', 'workshop_materials_workshop_id_index')) {
                $table->index('workshop_id', 'workshop_materials_workshop_id_index');
            }
        });

        // ------------------------------------------------------------------ //
        // material_grades                                                      //
        // ------------------------------------------------------------------ //
        Schema::table('material_grades', function (Blueprint $table) {
            // employee_id: radarChartDataPerBatch() flat query
            if (! $this->hasIndex('material_grades', 'material_grades_employee_id_index')) {
                $table->index('employee_id', 'material_grades_employee_id_index');
            }
            // material_id: JOIN with workshop_materials
            if (! $this->hasIndex('material_grades', 'material_grades_material_id_index')) {
                $table->index('material_id', 'material_grades_material_id_index');
            }
            // participant_id: grades->where('participant_id', ...) in workshop show
            if (! $this->hasIndex('material_grades', 'material_grades_participant_id_index')) {
                $table->index('participant_id', 'material_grades_participant_id_index');
            }
        });

        // ------------------------------------------------------------------ //
        // batch_participants                                                    //
        // ------------------------------------------------------------------ //
        Schema::table('batch_participants', function (Blueprint $table) {
            // Unique on (batch_id, employee_id) already exists.
            // Standalone employee_id for batchParticipants() relation.
            if (! $this->hasIndex('batch_participants', 'batch_participants_employee_id_index')) {
                $table->index('employee_id', 'batch_participants_employee_id_index');
            }
        });

        // ------------------------------------------------------------------ //
        // workshop_candidates                                                   //
        // ------------------------------------------------------------------ //
        Schema::table('workshop_candidates', function (Blueprint $table) {
            if (! $this->hasIndex('workshop_candidates', 'workshop_candidates_employee_id_index')) {
                $table->index('employee_id', 'workshop_candidates_employee_id_index');
            }
        });

        // ------------------------------------------------------------------ //
        // messages                                                             //
        // ------------------------------------------------------------------ //
        Schema::table('messages', function (Blueprint $table) {
            if (! $this->hasIndex('messages', 'messages_sender_id_index')) {
                $table->index('sender_id', 'messages_sender_id_index');
            }
            if (! $this->hasIndex('messages', 'messages_receiver_id_index')) {
                $table->index('receiver_id', 'messages_receiver_id_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropIndexIfExists('employees_name_index');
            $table->dropIndexIfExists('employees_plant_id_index');
            $table->dropIndexIfExists('employees_department_id_index');
            $table->dropIndexIfExists('employees_division_id_index');
            $table->dropIndexIfExists('employees_level_status_index');
            $table->dropIndexIfExists('employees_status_index');
        });

        Schema::table('activity_plans', function (Blueprint $table) {
            $table->dropIndexIfExists('activity_plans_employee_id_index');
            $table->dropIndexIfExists('activity_plans_status_index');
            $table->dropIndexIfExists('activity_plans_created_at_index');
        });

        Schema::table('activity_progress', function (Blueprint $table) {
            $table->dropIndexIfExists('activity_progress_plan_status_index');
        });

        Schema::table('workshops', function (Blueprint $table) {
            $table->dropIndexIfExists('workshops_batch_id_index');
            $table->dropIndexIfExists('workshops_status_index');
            $table->dropIndexIfExists('workshops_start_date_index');
        });

        Schema::table('workshop_participants', function (Blueprint $table) {
            $table->dropIndexIfExists('workshop_participants_employee_id_index');
        });

        Schema::table('workshop_evaluations', function (Blueprint $table) {
            $table->dropIndexIfExists('workshop_evaluations_employee_id_index');
            $table->dropIndexIfExists('workshop_evaluations_workshop_id_index');
            $table->dropIndexIfExists('workshop_evaluations_decision_index');
        });

        Schema::table('workshop_materials', function (Blueprint $table) {
            $table->dropIndexIfExists('workshop_materials_workshop_id_index');
        });

        Schema::table('material_grades', function (Blueprint $table) {
            $table->dropIndexIfExists('material_grades_employee_id_index');
            $table->dropIndexIfExists('material_grades_material_id_index');
            $table->dropIndexIfExists('material_grades_participant_id_index');
        });

        Schema::table('batch_participants', function (Blueprint $table) {
            $table->dropIndexIfExists('batch_participants_employee_id_index');
        });

        Schema::table('workshop_candidates', function (Blueprint $table) {
            $table->dropIndexIfExists('workshop_candidates_employee_id_index');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndexIfExists('messages_sender_id_index');
            $table->dropIndexIfExists('messages_receiver_id_index');
        });
    }

    /**
     * Check whether a named index already exists on a table.
     */
    private function hasIndex(string $table, string $indexName): bool
    {
        return collect(DB::select(
            "SHOW INDEX FROM `{$table}` WHERE Key_name = ?",
            [$indexName]
        ))->isNotEmpty();
    }
};
