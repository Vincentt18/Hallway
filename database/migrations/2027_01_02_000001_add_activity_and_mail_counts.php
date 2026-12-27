<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // When each person last used Hallway (updated at most every 15 minutes), for
        // "active this week" on the admin dashboard.
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('last_active_at')->nullable()->index();
        });

        // Emails sent per day and kind, to stay under the email service's daily limit.
        Schema::create('mail_counts', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('kind', 32);
            $table->unsignedInteger('sent')->default(0);
            $table->unique(['date', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_counts');
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['last_active_at']);
            $table->dropColumn('last_active_at');
        });
    }
};
