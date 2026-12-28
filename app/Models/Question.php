<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A question to a teacher. Asked anonymously by default: the teacher and everyone else see
 * "A student", and only administrators (and the asker) see who it was, to stop abuse.
 * Once answered, the question and answer are listed for the whole school.
 */
class Question extends Model
{
    use SoftDeletes;

    public const MAX_LENGTH = 1000;

    protected $fillable = ['user_id', 'teacher_id', 'is_anonymous', 'body', 'answer', 'answered_at'];

    protected function casts(): array
    {
        return ['is_anonymous' => 'boolean', 'answered_at' => 'datetime'];
    }

    /** Named "author" so reports and moderation find who is responsible, like posts. */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withDefault(User::deletedPlaceholder(...));
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id')->withDefault(User::deletedPlaceholder(...));
    }

    public function isAnswered(): bool
    {
        return $this->answered_at !== null;
    }

    /** Whether $viewer may know who asked: themselves, administrators, or a question asked by name. */
    public function askerVisibleTo(User $viewer): bool
    {
        return ! $this->is_anonymous || $viewer->id === $this->user_id || $viewer->isAdmin();
    }

    /**
     * Questions $viewer can see: every answered one, plus unanswered ones they asked, ones
     * waiting for them (teachers), and all of them for administrators.
     */
    public function scopeVisibleTo(Builder $query, User $viewer): Builder
    {
        if ($viewer->isAdmin()) {
            return $query;
        }

        return $query->where(fn (Builder $query) => $query
            ->whereNotNull('answered_at')
            ->orWhere('user_id', $viewer->id)
            ->orWhere('teacher_id', $viewer->id));
    }
}
