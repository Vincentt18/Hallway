<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** "I can help with Math" (an offer) or "I need help with Chemistry" (a request). */
class TutoringPost extends Model
{
    use SoftDeletes;

    public const KINDS = ['offer' => 'Can help', 'request' => 'Needs help'];

    protected $fillable = ['user_id', 'kind', 'subject', 'body', 'closed_at'];

    protected function casts(): array
    {
        return ['closed_at' => 'datetime'];
    }

    /** Named "author" so reports and moderation find who is responsible, like posts. */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withDefault(User::deletedPlaceholder(...));
    }

    /** The subjects people choose from (config/tutoring.php), so offers and requests match. */
    public static function subjects(): array
    {
        return config('tutoring.subjects');
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    public function isOffer(): bool
    {
        return $this->kind === 'offer';
    }

    /** "I can help with Math" / "I need help with Math". */
    public function headline(): string
    {
        return ($this->isOffer() ? 'Can help with ' : 'Needs help with ').$this->subject;
    }

    /** The other kind: offers match requests, and requests match offers. */
    public function matchingKind(): string
    {
        return $this->isOffer() ? 'request' : 'offer';
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('closed_at');
    }

    public function canBeManagedBy(User $user): bool
    {
        return $this->user_id === $user->id || $user->isAdmin();
    }
}
