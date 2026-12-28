<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One item on a group's shared to-do list, like "Finish slides by Friday". */
class GroupTask extends Model
{
    /** Ticked-off tasks shown under the open ones; older ones stay in the database. */
    public const DONE_SHOWN = 5;

    protected $fillable = ['group_id', 'user_id', 'title', 'due_on', 'done_at', 'done_by'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'done_at' => 'datetime'];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(SchoolGroup::class, 'group_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withDefault(User::deletedPlaceholder(...));
    }

    public function finisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by')->withDefault(User::deletedPlaceholder(...));
    }

    public function isDone(): bool
    {
        return $this->done_at !== null;
    }

    public function isOverdue(): bool
    {
        return ! $this->isDone() && $this->due_on && $this->due_on->lt(today());
    }

    /** "Due today", "Due tomorrow", "Due Fri", "Due Mar 4", or "Was due Mar 1" when late. */
    public function dueLabel(): ?string
    {
        if (! $this->due_on) {
            return null;
        }
        $date = $this->due_on;
        $when = match (true) {
            $date->isToday() => 'today',
            $date->isTomorrow() => 'tomorrow',
            $date->isYesterday() => 'yesterday',
            $date->gt(today()) && $date->lte(today()->addDays(6)) => $date->format('D'),
            default => $date->format('M j'),
        };

        return ($this->isOverdue() ? 'Was due ' : 'Due ').$when;
    }

    /** Open tasks by due date (undated last), oldest first within a day. */
    public function scopeOpenFirst(Builder $query): Builder
    {
        return $query->whereNull('done_at')
            ->orderByRaw('due_on IS NULL')
            ->orderBy('due_on')
            ->orderBy('id');
    }

    /** Group owners, moderators and administrators can delete any task; others their own. */
    public function canBeDeletedBy(User $user, ?string $memberRole): bool
    {
        return $this->user_id === $user->id
            || in_array($memberRole, ['owner', 'moderator'], true)
            || $this->group?->canBeManagedBy($user);
    }
}
