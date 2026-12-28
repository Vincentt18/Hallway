<?php

namespace App\Models;

use App\Support\Blocks;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory, SoftDeletes;

    /** Top-level comments shown on a post card before "View all comments". */
    public const CARD_COMMENT_LIMIT = 10;

    protected $fillable = [
        'user_id', 'group_id', 'body', 'link', 'visibility',
        'is_announcement', 'is_pinned', 'audience_grade', 'audience_section',
        'pinned_until', 'publish_at', 'hidden_at',
    ];

    /** How long an announcement can stay pinned, in days, as offered in the post box. */
    public const PIN_DAYS = [1 => '1 day', 3 => '3 days', 7 => '1 week', 14 => '2 weeks'];

    protected function casts(): array
    {
        return [
            'is_announcement' => 'boolean',
            'is_pinned' => 'boolean',
            'pinned_until' => 'datetime',
            'publish_at' => 'datetime',
            'hidden_at' => 'datetime',
        ];
    }

    /** Students who saw this announcement (see AnnouncementViews). */
    public function views(): HasMany
    {
        return $this->hasMany(PostView::class);
    }

    /** Written now, to go out later (see the Scheduled box on the feed). */
    public function isScheduled(): bool
    {
        return $this->publish_at !== null && $this->publish_at->isFuture();
    }

    /** When the post went (or goes) out: its scheduled time, or when it was written. */
    public function postedAt(): Carbon
    {
        return $this->publish_at ?? $this->created_at;
    }

    /** Pinned to the top of the feed right now. Pins without an end date stay until taken off. */
    public function isPinnedNow(): bool
    {
        return $this->is_pinned && ($this->pinned_until === null || $this->pinned_until->isFuture());
    }

    /** Hidden automatically after several reports, until an administrator reviews them. */
    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }

    public function scopeCurrentlyPinned(Builder $query): Builder
    {
        return $query->where('is_pinned', true)
            ->where(fn (Builder $query) => $query->whereNull('pinned_until')->orWhere('pinned_until', '>', now()));
    }

    public function scopeNotCurrentlyPinned(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query->where('is_pinned', false)->orWhere('pinned_until', '<=', now()));
    }

    /** Newest first, by when each post went out (a scheduled post counts from its time). */
    public function scopeNewestFirst(Builder $query): Builder
    {
        return $query->orderByRaw('COALESCE(posts.publish_at, posts.created_at) DESC')->orderByDesc('posts.id');
    }

    /** Posts that are out: not waiting for their scheduled time. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query->whereNull('posts.publish_at')->orWhere('posts.publish_at', '<=', now()));
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withDefault(User::deletedPlaceholder(...));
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

    /** People who bookmarked this post (see Saved posts). */
    public function savers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_posts')->withTimestamps();
    }

    /**
     * How many of each reaction, in the order they are offered, leaving out the ones nobody
     * used. Needs the reactions_*_count columns that forCards() adds.
     *
     * @return array<string, int>
     */
    public function reactionCounts(): array
    {
        $counts = [];
        foreach (array_keys(Like::REACTIONS) as $reaction) {
            $count = (int) ($this->{'reactions_'.$reaction.'_count'} ?? 0);
            if ($count > 0) {
                $counts[$reaction] = $count;
            }
        }

        return $counts;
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
                ->orWhere('posts.user_id', $viewer->id);
        })
            // Scheduled posts, and posts hidden while their reports are reviewed, only reach their author.
            ->where(fn (Builder $query) => $query->where('posts.user_id', $viewer->id)->orWhere(fn (Builder $query) => $query
                ->whereNull('posts.hidden_at')
                ->where(fn (Builder $query) => $query->whereNull('posts.publish_at')->orWhere('posts.publish_at', '<=', now()))))
            // Posts in a deleted group disappear with it, for everyone including their author.
            ->where(fn (Builder $query) => $query->whereNull('group_id')->orWhereHas('group'))
            // Nobody sees posts by someone they blocked, or who blocked them.
            ->when(Blocks::idsFor($viewer), fn (Builder $query, array $blocked) => $query->whereNotIn('posts.user_id', $blocked))
            // Announcements for one grade (or one section of it) reach those students only.
            // Teachers and administrators see them all, to know what each class was told.
            ->when($viewer->role === 'student', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereNull('audience_grade')
                ->orWhere('posts.user_id', $viewer->id)
                ->orWhere(fn (Builder $query) => $query
                    ->where('audience_grade', (string) $viewer->grade)
                    ->where(fn (Builder $query) => $query
                        ->whereNull('audience_section')
                        ->orWhereRaw('LOWER(audience_section) = ?', [mb_strtolower(trim((string) $viewer->section))])))));
    }

    /** "Grade 8" or "Grade 8 · Section B", for an announcement meant for part of the school. */
    public function audienceLabel(): ?string
    {
        if (! $this->audience_grade) {
            return null;
        }

        return $this->audience_grade.($this->audience_section ? ' · Section '.$this->audience_section : '');
    }

    /**
     * The grades and sections an announcement can be meant for: those of approved students,
     * so a typo can't send an announcement to nobody.
     *
     * @return array{grades: list<string>, sections: list<string>}
     */
    public static function audienceOptions(): array
    {
        $students = User::where('role', 'student')->where('status', 'approved');

        return [
            'grades' => (clone $students)->whereNotNull('grade')->distinct()->pluck('grade')
                ->sortBy(fn (string $grade) => [(int) preg_replace('/\D+/', '', $grade) ?: PHP_INT_MAX, $grade])->values()->all(),
            'sections' => (clone $students)->whereNotNull('section')->distinct()->pluck('section')
                ->map(fn (string $section) => trim($section))->unique(fn (string $section) => mb_strtolower($section))->sort()->values()->all(),
        ];
    }

    /**
     * Everything the post-card component needs, loaded the same way on every page.
     *
     * Only top-level comments are loaded as "comments" (each with its replies), so replies
     * are never shown twice. comments_count counts every comment, replies included.
     */
    public function scopeForCards(Builder $query, User $viewer): Builder
    {
        return $query
            ->with([
                'author',
                'images',
                'comments' => fn ($comments) => $comments->threads()->limit(self::CARD_COMMENT_LIMIT),
            ])
            ->withCount([
                'comments',
                'likes',
                'comments as top_level_comments_count' => fn ($comments) => $comments->whereNull('parent_id'),
                ...collect(Like::REACTIONS)->keys()->mapWithKeys(fn (string $reaction) => [
                    'likes as reactions_'.$reaction.'_count' => fn ($likes) => $likes->where('reaction', $reaction),
                ])->all(),
            ])
            ->withExists([
                'likes as liked_by_me' => fn ($likes) => $likes->where('user_id', $viewer->id),
                'savers as saved_by_me' => fn ($savers) => $savers->where('users.id', $viewer->id),
            ])
            // Which reaction the viewer left, if any (a person leaves at most one per post).
            ->withMax(['likes as my_reaction' => fn ($likes) => $likes->where('user_id', $viewer->id)], 'reaction');
    }
}
