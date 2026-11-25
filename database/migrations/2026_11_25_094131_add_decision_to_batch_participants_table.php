<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('batch_participants', function (Blueprint $table) {
            $table->string('decision', 20)->nullable()->after('added_by');
            $table->string('decision_notes', 500)->nullable()->after('decision');
            $table->foreignId('decided_by')->nullable()->after('decision_notes')->constrained('user_accounts')->nullOnDelete();
            $table->timestamp('decided_at')->nullable()->after('decided_by');

            $table->index(['batch_id', 'decision'], 'batch_participants_batch_decision_index');
        });
    }

    public function down(): void
    {
        Schema::table('batch_participants', function (Blueprint $table) {
            $table->dropIndexIfExists('batch_participants_batch_decision_index');
            $table->dropConstrainedForeignId('decided_by');
            $table->dropColumn(['decision', 'decision_notes', 'decided_at']);
        });
    }
};
