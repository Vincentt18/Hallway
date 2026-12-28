<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Set when an administrator gives someone a temporary password: they choose their own
        // at their next sign-in.
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false)->after('password');
        });

        // When each person going to an event was reminded, so nobody hears twice.
        Schema::table('event_rsvps', function (Blueprint $table) {
            $table->timestamp('reminded_at')->nullable()->after('status');
        });

        // Announcements for one grade, or one section of it. Empty means the whole school.
        Schema::table('posts', function (Blueprint $table) {
            $table->string('audience_grade', 50)->nullable()->after('visibility');
            $table->string('audience_section', 50)->nullable()->after('audience_grade');
            $table->index(['audience_grade', 'audience_section']);
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex(['audience_grade', 'audience_section']);
            $table->dropColumn(['audience_grade', 'audience_section']);
        });
        Schema::table('event_rsvps', function (Blueprint $table) {
            $table->dropColumn('reminded_at');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('must_change_password');
        });
    }
};
