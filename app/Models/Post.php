<?php

namespace App\Models;

use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id', 'group_id', 'body', 'link', 'visibility',
        'is_announcement', 'is_pinned',
    ];

    protected function casts(): array
    {
        return ['is_announcement' => 'boolean', 'is_pinned' => 'boolean'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(SchoolGroup::class, 'group_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(PostImage::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function likes(): MorphMany
    {
        return $this->morphMany(Like::class, 'likeable');
    }

    public function scopeVisibleTo(Builder $query, User $viewer): Builder
    {
        return $query->where(function (Builder $query) use ($viewer) {
            $query->where('visibility', 'public')
                ->orWhere(function (Builder $query) use ($viewer) {
                    $query->where('visibility', 'friends')
                        ->whereHas('author', fn (Builder $author) => $author
                            ->whereKey($viewer->id)
                            ->orWhereHas('sentFriendRequests', fn (Builder $friendship) => $friendship
                                ->where('addressee_id', $viewer->id)
                                ->where('status', 'accepted'))
                            ->orWhereHas('receivedFriendRequests', fn (Builder $friendship) => $friendship
                                ->where('requester_id', $viewer->id)
                                ->where('status', 'accepted')));
                })
                ->orWhere(function (Builder $query) use ($viewer) {
                    $query->where('visibility', 'group')
                        ->whereHas('group.members', fn (Builder $members) => $members
                            ->where('users.id', $viewer->id)
                            ->where('group_members.status', 'approved'));
                })
                ->orWhere('user_id', $viewer->id);
        });
    }
}
