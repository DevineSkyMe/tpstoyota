<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove the HRD and Manager roles and every account that owns them.
     * Related records are reassigned to the primary Admin account so history
     * is preserved instead of being cascade-deleted.
     */
    public function up(): void
    {
        $removedRoles = ['hrd', 'manager'];

        Schema::dropIfExists('workshop_hrd_reviews');

        $adminId = DB::table('user_accounts')->where('role', 'admin')->orderBy('id')->value('id');

        if (! $adminId) {
            $adminId = DB::table('user_accounts')->insertGetId([
                'username' => 'admin',
                'email' => 'admin@tps.local',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $removedIds = DB::table('user_accounts')->whereIn('role', $removedRoles)->pluck('id');

        if ($removedIds->isNotEmpty()) {
            $reassign = [
                ['workshop_candidates', 'recommended_by'],
                ['workshop_participants', 'confirmed_by'],
                ['workshop_score_reports', 'generated_by'],
                ['activity_followups', 'admin_id'],
                ['messages', 'sender_id'],
                ['messages', 'receiver_id'],
            ];

            foreach ($reassign as [$table, $column]) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                    DB::table($table)->whereIn($column, $removedIds)->update([$column => $adminId]);
                }
            }

            $nullables = [
                'workshops' => 'created_by',
                'workshop_evaluations' => 'evaluated_by_id',
                'workshop_evidences' => 'reviewed_by',
                'material_grades' => 'graded_by',
                'activity_progress' => ['submitted_by', 'reviewed_by'],
            ];

            foreach ($nullables as $table => $columns) {
                foreach ((array) $columns as $column) {
                    if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                        DB::table($table)->whereIn($column, $removedIds)->update([$column => null]);
                    }
                }
            }

            DB::table('user_accounts')->whereIn('id', $removedIds)->delete();
        }

        Schema::table('user_accounts', function (Blueprint $table) {
            $table->string('role', 20)->default('karyawan')->change();
        });
    }

    public function down(): void
    {
        // Deleted accounts and their reassigned history cannot be restored safely.
    }
};
