<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workshop_score_reports', function (Blueprint $table) {
            $table->timestamp('sent_to_admin_at')->nullable()->after('sent_to_director_at');
        });
    }

    public function down(): void
    {
        Schema::table('workshop_score_reports', function (Blueprint $table) {
            $table->dropColumn('sent_to_admin_at');
        });
    }
};
