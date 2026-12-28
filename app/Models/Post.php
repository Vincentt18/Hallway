<?php

namespace App\Models;

use App\Support\Blocks;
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

    /** Top-level comments shown on a post card before "View all comments". */
    public const CARD_COMMENT_LIMIT = 10;

    protected $fillable = [
        'user_id', 'group_id', 'body', 'link', 'visibility',
        'is_announcement', 'is_pinned', 'audience_grade', 'audience_section',
    ];

    protected function casts(): array
    {
        return ['is_announcement' => 'boolean', 'is_pinned' => 'boolean'];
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
        })
            // Posts in a deleted group disappear with it, for everyone including their author.
            ->where(fn (Builder $query) => $query->whereNull('group_id')->orWhereHas('group'))
            // Nobody sees posts by someone they blocked, or who blocked them.
            ->when(Blocks::idsFor($viewer), fn (Builder $query, array $blocked) => $query->whereNotIn('user_id', $blocked))
            // Announcements for one grade (or one section of it) reach those students only.
            // Teachers and administrators see them all, to know what each class was told.
            ->when($viewer->role === 'student', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereNull('audience_grade')
                ->orWhere('user_id', $viewer->id)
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
            ])
            ->withExists(['likes as liked_by_me' => fn ($likes) => $likes->where('user_id', $viewer->id)]);
    }
}
