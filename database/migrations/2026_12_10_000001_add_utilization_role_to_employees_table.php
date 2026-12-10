<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('employees', 'utilization_role')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->string('utilization_role', 20)->nullable()->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('employees', 'utilization_role')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('utilization_role');
            });
        }
    }
};
