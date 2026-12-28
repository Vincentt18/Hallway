<?php

namespace App\Support;

use App\Models\TutoringPost;
use App\Models\User;
use App\Notifications\TutoringMatchNotification;
use Illuminate\Support\Collection;

/**
 * Pairs "I can help with Math" with "I need help with Math": open posts of the other kind
 * in the same subject, by other people, recent enough, and nobody blocked either way.
 */
class TutoringMatches
{
    /**
     * The matching open posts, one per person (their newest).
     *
     * @return Collection<int, TutoringPost>
     */
    public static function for(TutoringPost $post, ?int $limit = null): Collection
    {
        if (! $post->isOpen()) {
            return collect();
        }
        $owner = $post->author;
        $blocked = $owner->exists ? Blocks::idsFor($owner) : [];
        $limit ??= (int) config('tutoring.match_limit');

        return TutoringPost::open()
            ->where('kind', $post->matchingKind())
            ->where('subject', $post->subject)
            ->where('user_id', '!=', $post->user_id)
            ->whereNotIn('user_id', $blocked)
            ->where('created_at', '>=', now()->subDays((int) config('tutoring.match_days')))
            ->whereHas('author', fn ($query) => $query->where('status', 'approved'))
            ->with('author')
            ->latest()
            ->limit($limit * 5)
            ->get()
            ->unique('user_id')
            ->take($limit)
            ->values();
    }

    /** Tells the people behind the matching posts. Returns how many were told. */
    public static function notify(TutoringPost $post): int
    {
        $matches = self::for($post);
        foreach ($matches as $match) {
            $match->author->notify(new TutoringMatchNotification($post));
        }

        return $matches->count();
    }

    /**
     * For each of $user's open posts, who matches it: shown at the top of the board.
     *
     * @return Collection<int, array{post: TutoringPost, matches: Collection<int, TutoringPost>}>
     */
    public static function forUser(User $user): Collection
    {
        return TutoringPost::open()->where('user_id', $user->id)->latest()->get()
            ->each->setRelation('author', $user)
            ->map(fn (TutoringPost $post) => ['post' => $post, 'matches' => self::for($post, 5)]);
    }
}
