<?php

namespace App\Models;

use Database\Factories\PollFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Poll extends Model
{
    /** @use HasFactory<PollFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = ['created_by', 'question', 'closes_at', 'correct_option_id'];

    protected function casts(): array
    {
        return ['closes_at' => 'datetime'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withDefault(User::deletedPlaceholder(...));
    }

    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class);
    }

    /** Whoever asked the question, and administrators, may edit, close or delete the poll. */
    public function canBeManagedBy(User $user): bool
    {
        return $this->created_by === $user->id || $user->isAdmin();
    }

    public function isClosed(): bool
    {
        return $this->closes_at !== null && $this->closes_at->isPast();
    }

    /** A quiz (or exit ticket) is a poll with a right answer. */
    public function isQuiz(): bool
    {
        return $this->correct_option_id !== null;
    }

    /**
     * Whether $viewer may see the votes so far. Everyone can for a normal poll. For a quiz,
     * students only once it closes, so the most popular answer doesn't give the right one away.
     */
    public function resultsVisibleTo(User $viewer): bool
    {
        return ! $this->isQuiz() || $this->isClosed() || $this->canBeManagedBy($viewer);
    }

    /**
     * For a quiz: how each class did, by the grade and section of whoever answered. Students
     * without a grade are listed as "No grade".
     *
     * @return Collection<int, array{label: string, answered: int, correct: int, percent: int}>
     */
    public function sectionResults(): Collection
    {
        if (! $this->isQuiz()) {
            return collect();
        }

        return $this->votes()
            ->join('users', 'users.id', '=', 'poll_votes.user_id')
            ->selectRaw('users.grade as grade, users.section as section, COUNT(*) as answered, SUM(CASE WHEN poll_votes.poll_option_id = ? THEN 1 ELSE 0 END) as correct', [$this->correct_option_id])
            ->groupBy('users.grade', 'users.section')
            ->get()
            ->map(fn ($row) => [
                'label' => $row->grade ? trim($row->grade.($row->section ? ' · Section '.$row->section : '')) : 'No grade',
                'answered' => (int) $row->answered,
                'correct' => (int) $row->correct,
                'percent' => (int) round($row->correct / max(1, $row->answered) * 100),
            ])
            ->sortBy('label', SORT_NATURAL)
            ->values();
    }
}
