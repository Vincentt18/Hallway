<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A holiday, exam week or day without classes, shown on the school calendar beside events. */
class SchoolDate extends Model
{
    /** Each kind, with its label and colours (light and dark). */
    public const KINDS = [
        'holiday' => ['label' => 'Holiday', 'class' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-200'],
        'exam' => ['label' => 'Exams', 'class' => 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-200'],
        'no_classes' => ['label' => 'No classes', 'class' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-200'],
        'other' => ['label' => 'School date', 'class' => 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-200'],
    ];

    protected $fillable = ['title', 'kind', 'starts_on', 'ends_on', 'created_by'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withDefault(User::deletedPlaceholder(...));
    }

    public function lastDay(): CarbonInterface
    {
        return $this->ends_on ?? $this->starts_on;
    }

    public function covers(CarbonInterface $day): bool
    {
        return $day->betweenIncluded($this->starts_on->copy()->startOfDay(), $this->lastDay()->copy()->endOfDay());
    }

    /** "Dec 23" or "Dec 23 – Jan 2". */
    public function rangeLabel(): string
    {
        if (! $this->ends_on || $this->ends_on->isSameDay($this->starts_on)) {
            return $this->starts_on->format('D, M j');
        }

        return $this->starts_on->format('M j').' – '.$this->ends_on->format($this->ends_on->isSameMonth($this->starts_on) ? 'j' : 'M j');
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind]['label'] ?? 'School date';
    }

    public function kindClass(): string
    {
        return self::KINDS[$this->kind]['class'] ?? self::KINDS['other']['class'];
    }

    /** Dates that touch the days from $from to $to. */
    public function scopeOverlapping(Builder $query, CarbonInterface $from, CarbonInterface $to): Builder
    {
        return $query->where('starts_on', '<=', $to->toDateString())
            ->where(fn (Builder $query) => $query
                ->where('ends_on', '>=', $from->toDateString())
                ->orWhere(fn (Builder $query) => $query->whereNull('ends_on')->where('starts_on', '>=', $from->toDateString())));
    }
}
