<?php

namespace App\Models;

use Database\Factories\CommentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Comment extends Model
{
    /** @use HasFactory<CommentFactory> */
    use HasFactory, SoftDeletes;

    /** How long after posting its author can still edit a comment. */
    public const EDIT_MINUTES = 15;

    protected $fillable = ['post_id', 'user_id', 'parent_id', 'body', 'edited_at'];

    protected function casts(): array
    {
        return ['edited_at' => 'datetime'];
    }

    /** Its author can fix it for the first few minutes, while few people have read it. */
    public function canBeEditedBy(User $user): bool
    {
        return $this->user_id === $user->id
            && $this->created_at !== null
            && $this->created_at->gt(now()->subMinutes(self::EDIT_MINUTES));
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withDefault(User::deletedPlaceholder(...));
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }

    /**
     * Top-level comments, newest first, each with its replies: the order used on post cards
     * and by "View all comments". The id tie-break keeps comments from the same second stable.
     */
    public function scopeThreads(Builder $query): Builder
    {
        return $query->whereNull('parent_id')
            ->latest()
            ->latest('id')
            ->with(['author', 'replies.author']);
    }

    public function likes(): MorphMany
    {
        return $this->morphMany(Like::class, 'likeable');
    }
}
