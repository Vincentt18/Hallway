<?php

namespace App\Support;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Read receipts for announcements: "Seen by 34 of 40 students in Grade 10 · Section B".
 * A student has seen an announcement once it was on a page they opened (the feed, the post
 * itself, a group or Saved). Only students are counted, and only the post's author and
 * administrators see the numbers.
 */
class AnnouncementViews
{
    /** @param  iterable<Post>  $posts  the posts shown to $viewer */
    public static function record(User $viewer, iterable $posts): void
    {
        if ($viewer->role !== 'student') {
            return;
        }
        $rows = collect($posts)
            ->filter(fn (Post $post) => $post->is_announcement && $post->user_id !== $viewer->id && ! $post->isScheduled())
            ->map(fn (Post $post) => ['post_id' => $post->id, 'user_id' => $viewer->id, 'created_at' => now()])
            ->values()->all();
        if ($rows !== []) {
            DB::table('post_views')->insertOrIgnore($rows);
        }
    }

    /** Whether $viewer gets to see who has seen $post. */
    public static function visibleTo(Post $post, User $viewer): bool
    {
        return $post->is_announcement && ($post->user_id === $viewer->id || $viewer->isAdmin());
    }

    /**
     * The students an announcement is meant for: one grade (or section of it), a group's
     * students, or every approved student.
     */
    public static function audience(Post $post): Builder
    {
        return User::query()
            ->where('role', 'student')
            ->where('status', 'approved')
            ->when($post->group_id, fn (Builder $query) => $query->whereHas('groups', fn (Builder $groups) => $groups
                ->where('groups.id', $post->group_id)->where('group_members.status', 'approved')))
            ->when(! $post->group_id && $post->audience_grade, fn (Builder $query) => $query
                ->where('grade', $post->audience_grade)
                ->when($post->audience_section, fn (Builder $query) => $query->whereRaw('LOWER(TRIM(section)) = ?', [mb_strtolower(trim($post->audience_section))])));
    }

    /** Where the announcement went, for the receipt: "in Grade 10 · Section B", "in Chess Club", "at school". */
    public static function audienceLabel(Post $post): string
    {
        return match (true) {
            (bool) $post->group_id => 'in '.($post->group?->name ?? 'the group'),
            (bool) $post->audience_grade => 'in '.$post->audienceLabel(),
            default => 'at school',
        };
    }

    /** @return array{seen: int, total: int, label: string} */
    public static function summary(Post $post): array
    {
        $audience = self::audience($post);
        $total = (clone $audience)->count();
        $seen = (clone $audience)->whereIn('id', DB::table('post_views')->where('post_id', $post->id)->select('user_id'))->count();

        return ['seen' => $seen, 'total' => $total, 'label' => self::audienceLabel($post)];
    }

    /** The students it was meant for who haven't seen it yet, by name. */
    public static function notSeen(Post $post, int $limit = 100)
    {
        return self::audience($post)
            ->whereNotIn('id', DB::table('post_views')->where('post_id', $post->id)->select('user_id'))
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'grade', 'section']);
    }
}
