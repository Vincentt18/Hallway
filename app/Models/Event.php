<?php

namespace App\Models;

use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = ['creator_id', 'title', 'description', 'location', 'cover', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id')->withDefault(User::deletedPlaceholder(...));
    }

    public function rsvps(): HasMany
    {
        return $this->hasMany(EventRsvp::class);
    }

    /** Whoever created the event, and administrators, may edit or cancel it. */
    public function canBeManagedBy(User $user): bool
    {
        return $this->creator_id === $user->id || $user->isAdmin();
    }

    /** True once the event is over: its end time, or its start time when it has no end. */
    public function hasEnded(): bool
    {
        return ($this->ends_at ?? $this->starts_at)->isPast();
    }
}
