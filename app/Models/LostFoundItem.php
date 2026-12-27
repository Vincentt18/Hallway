<?php

namespace App\Models;

use Database\Factories\LostFoundItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LostFoundItem extends Model
{
    /** @use HasFactory<LostFoundItemFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = ['user_id', 'title', 'description', 'photo', 'status', 'location', 'happened_on', 'claimed_at'];

    protected function casts(): array
    {
        return [
            'happened_on' => 'date',
            'claimed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withDefault(User::deletedPlaceholder(...));
    }

    /** The person who posted it can change, resolve and delete it; so can administrators. */
    public function canBeManagedBy(User $user): bool
    {
        return $this->user_id === $user->id || $user->isAdmin();
    }

    public function isClaimed(): bool
    {
        return $this->status === 'claimed';
    }
}
