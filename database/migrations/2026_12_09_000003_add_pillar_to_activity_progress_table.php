<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('activity_progress', 'pillar')) {
            Schema::table('activity_progress', function (Blueprint $table) {
                $table->string('pillar', 20)->nullable()->after('activity_plan_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('activity_progress', 'pillar')) {
            Schema::table('activity_progress', function (Blueprint $table) {
                $table->dropColumn('pillar');
            });
        }
    }
};
