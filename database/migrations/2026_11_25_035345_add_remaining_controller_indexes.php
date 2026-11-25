<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            if (! $this->hasIndex('batches', 'batches_year_status_index')) {
                $table->index(['year', 'status'], 'batches_year_status_index');
            }
            if (! $this->hasIndex('batches', 'batches_tps_range_index')) {
                $table->index(['from_tps_level', 'target_tps_level'], 'batches_tps_range_index');
            }
        });

        Schema::table('workshop_candidates', function (Blueprint $table) {
            if (! $this->hasIndex('workshop_candidates', 'workshop_candidates_tlc_status_index')) {
                $table->index('tlc_status', 'workshop_candidates_tlc_status_index');
            }
            if (! $this->hasIndex('workshop_candidates', 'workshop_candidates_target_level_index')) {
                $table->index('target_tps_level', 'workshop_candidates_target_level_index');
            }
        });

        Schema::table('workshop_score_reports', function (Blueprint $table) {
            if (! $this->hasIndex('workshop_score_reports', 'workshop_score_reports_workshop_id_index')) {
                $table->index('workshop_id', 'workshop_score_reports_workshop_id_index');
            }
            if (! $this->hasIndex('workshop_score_reports', 'workshop_score_reports_generated_at_index')) {
                $table->index('generated_at', 'workshop_score_reports_generated_at_index');
            }
        });

        Schema::table('workshop_participants', function (Blueprint $table) {
            if (! $this->hasIndex('workshop_participants', 'workshop_participants_status_index')) {
                $table->index('confirmation_status', 'workshop_participants_status_index');
            }
        });

        Schema::table('activity_plans', function (Blueprint $table) {
            if (! $this->hasIndex('activity_plans', 'activity_plans_planned_start_index')) {
                $table->index('planned_start', 'activity_plans_planned_start_index');
            }
        });

        Schema::table('user_accounts', function (Blueprint $table) {
            if (! $this->hasIndex('user_accounts', 'user_accounts_role_index')) {
                $table->index('role', 'user_accounts_role_index');
            }
            if (! $this->hasIndex('user_accounts', 'user_accounts_employee_id_index')) {
                $table->index('employee_id', 'user_accounts_employee_id_index');
            }
        });

        Schema::table('messages', function (Blueprint $table) {
            if (! $this->hasIndex('messages', 'messages_receiver_read_index')) {
                $table->index(['receiver_id', 'is_read'], 'messages_receiver_read_index');
            }
            if (! $this->hasIndex('messages', 'messages_related_type_index')) {
                $table->index('related_type', 'messages_related_type_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->dropIndexIfExists('batches_year_status_index');
            $table->dropIndexIfExists('batches_tps_range_index');
        });

        Schema::table('workshop_candidates', function (Blueprint $table) {
            $table->dropIndexIfExists('workshop_candidates_tlc_status_index');
            $table->dropIndexIfExists('workshop_candidates_target_level_index');
        });

        Schema::table('workshop_score_reports', function (Blueprint $table) {
            $table->dropIndexIfExists('workshop_score_reports_workshop_id_index');
            $table->dropIndexIfExists('workshop_score_reports_generated_at_index');
        });

        Schema::table('workshop_participants', function (Blueprint $table) {
            $table->dropIndexIfExists('workshop_participants_status_index');
        });

        Schema::table('activity_plans', function (Blueprint $table) {
            $table->dropIndexIfExists('activity_plans_planned_start_index');
        });

        Schema::table('user_accounts', function (Blueprint $table) {
            $table->dropIndexIfExists('user_accounts_role_index');
            $table->dropIndexIfExists('user_accounts_employee_id_index');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndexIfExists('messages_receiver_read_index');
            $table->dropIndexIfExists('messages_related_type_index');
        });
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        return collect(DB::select(
            "SHOW INDEX FROM `{$table}` WHERE Key_name = ?",
            [$indexName]
        ))->isNotEmpty();
    }
};
