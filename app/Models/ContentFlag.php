<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A post or comment that matched a "warn" banned word and is waiting for a moderator.
 */
class ContentFlag extends Model
{
    protected $fillable = ['flaggable_type', 'flaggable_id', 'user_id', 'word', 'status', 'reviewed_by', 'reviewed_at'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    /**
     * Queue content for review. Editing already-flagged content updates its open flag instead of adding another.
     */
    public static function raise(Model $content, User $author, string $word): self
    {
        return static::updateOrCreate(
            [
                'flaggable_type' => $content->getMorphClass(),
                'flaggable_id' => $content->getKey(),
                'status' => 'open',
            ],
            ['user_id' => $author->id, 'word' => $word],
        );
    }

    public function flaggable(): MorphTo
    {
        return $this->morphTo();
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withDefault(User::deletedPlaceholder(...));
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withDefault(User::deletedPlaceholder(...));
    }
}
