<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Group to-do lists, anonymous questions to teachers, the tutoring board, saved posts, and
 * reactions on posts (a like now says which emoji; existing likes were hearts).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 200);
            $table->date('due_on')->nullable();
            $table->timestamp('done_at')->nullable();
            $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['group_id', 'done_at']);
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            // Kept for moderation only: teachers and other students never see who asked.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_anonymous')->default(true);
            $table->text('body');
            $table->text('answer')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['teacher_id', 'answered_at']);
        });

        Schema::create('tutoring_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10); // offer: "I can help", request: "I need help"
            $table->string('subject', 60);
            $table->text('body')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['subject', 'kind', 'closed_at']);
        });

        Schema::create('saved_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'post_id']);
        });

        Schema::table('likes', function (Blueprint $table) {
            $table->string('reaction', 10)->default('love')->after('likeable_type');
        });
    }

    public function down(): void
    {
        Schema::table('likes', function (Blueprint $table) {
            $table->dropColumn('reaction');
        });
        Schema::dropIfExists('saved_posts');
        Schema::dropIfExists('tutoring_posts');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('group_tasks');
    }
};
