<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Lets an administrator reply to a suggestion. The reply is shown to the student who sent
 * it; responded_by is kept even if that administrator's account is later removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suggestions', function (Blueprint $table) {
            $table->text('response')->nullable()->after('status');
            $table->foreignId('responded_by')->nullable()->after('response')->constrained('users')->nullOnDelete();
            $table->timestamp('responded_at')->nullable()->after('responded_by');
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('suggestions', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropConstrainedForeignId('responded_by');
            $table->dropColumn(['response', 'responded_at']);
        });
    }
};
