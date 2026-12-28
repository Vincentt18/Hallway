<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quiz polls (a correct answer), announcement read receipts, scheduled posts, pins that end,
 * posts hidden after several reports, the school calendar (holidays and exam weeks), the
 * clubs directory (official groups, meeting times, officers), and replies to reporters.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('polls', function (Blueprint $table) {
            // Not a foreign key: the options belong to the poll, and are replaced together.
            $table->unsignedBigInteger('correct_option_id')->nullable()->after('closes_at');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->timestamp('pinned_until')->nullable()->after('is_pinned');
            $table->timestamp('publish_at')->nullable()->after('pinned_until')->index();
            $table->timestamp('hidden_at')->nullable()->after('publish_at');
        });

        Schema::create('post_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->unique(['post_id', 'user_id']);
        });

        Schema::create('school_dates', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('kind', 20); // holiday, exam, no_classes, other
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['starts_on', 'ends_on']);
        });

        Schema::table('groups', function (Blueprint $table) {
            $table->boolean('is_official')->default(false)->after('is_private');
            $table->string('meeting_times', 150)->nullable()->after('is_official');
        });

        Schema::table('group_members', function (Blueprint $table) {
            $table->string('officer_title', 50)->nullable()->after('role');
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->text('response')->nullable()->after('details');
        });
    }

    public function down(): void
    {
        Schema::table('reports', fn (Blueprint $table) => $table->dropColumn('response'));
        Schema::table('group_members', fn (Blueprint $table) => $table->dropColumn('officer_title'));
        Schema::table('groups', fn (Blueprint $table) => $table->dropColumn(['is_official', 'meeting_times']));
        Schema::dropIfExists('school_dates');
        Schema::dropIfExists('post_views');
        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex(['publish_at']);
            $table->dropColumn(['pinned_until', 'publish_at', 'hidden_at']);
        });
        Schema::table('polls', fn (Blueprint $table) => $table->dropColumn('correct_option_id'));
    }
};
