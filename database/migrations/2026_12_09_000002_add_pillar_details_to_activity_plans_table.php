<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('activity_plans', 'pillar_details')) {
            Schema::table('activity_plans', function (Blueprint $table) {
                $table->json('pillar_details')->nullable()->after('pillar');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('activity_plans', 'pillar_details')) {
            Schema::table('activity_plans', function (Blueprint $table) {
                $table->dropColumn('pillar_details');
            });
        }
    }
};
