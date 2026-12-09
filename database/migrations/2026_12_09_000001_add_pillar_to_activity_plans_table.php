<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('activity_plans', 'pillar')) {
            Schema::table('activity_plans', function (Blueprint $table) {
                $table->string('pillar', 30)->nullable()->after('category');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('activity_plans', 'pillar')) {
            Schema::table('activity_plans', function (Blueprint $table) {
                $table->dropColumn('pillar');
            });
        }
    }
};
