<?php

namespace App\Support;

use App\Models\Comment;
use App\Models\EventRsvp;
use App\Models\GroupMember;
use App\Models\Like;
use App\Models\Message;
use App\Models\PollVote;
use App\Models\Post;
use App\Models\Question;
use App\Models\TutoringPost;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * "Your year in Hallway": what someone did in one calendar year, with a few badges for it.
 * Everything is counted from what's already stored; nothing extra is tracked.
 */
class WrapUp
{
    /** The badges, in the order shown: [title, description, emoji, earned when]. */
    private const BADGES = [
        'first_post' => ['First post', 'Shared something with the school', '✍️'],
        'storyteller' => ['Storyteller', 'Wrote 10 posts or more', '📣'],
        'crowd_pleaser' => ['Crowd pleaser', 'Got 25 reactions or more', '🌟'],
        'conversation' => ['Conversation starter', 'Wrote 20 comments or more', '💬'],
        'regular' => ['Event regular', 'Went to 3 events or more', '🎟️'],
        'joiner' => ['Joiner', 'Joined 3 groups or more', '🤝'],
        'friendly' => ['Friendly face', 'Made 5 friends or more', '😊'],
        'helper' => ['Helping hand', 'Offered to tutor someone', '🎓'],
        'curious' => ['Curious mind', 'Asked a teacher a question', '❓'],
        'voter' => ['Voice heard', 'Answered 5 polls or quizzes', '🗳️'],
        'answerer' => ['Open door', 'Answered 5 student questions', '🧑‍🏫'],
    ];

    /** Years someone can look back on: from the year they joined to this one. */
    public static function years(User $user): array
    {
        return range((int) now()->year, (int) min($user->created_at?->year ?? now()->year, now()->year));
    }

    /** @return array<string, mixed> */
    public static function for(User $user, int $year): array
    {
        $from = Carbon::create($year, 1, 1)->startOfDay();
        $to = $from->copy()->endOfYear();
        $between = [$from, $to];

        $posts = Post::where('user_id', $user->id)->published()->whereBetween('created_at', $between);
        $postIds = (clone $posts)->pluck('id');
        $reactionsReceived = Like::where('likeable_type', Post::class)->whereIn('likeable_id', $postIds)->where('user_id', '!=', $user->id);
        $topPost = $postIds->isEmpty() ? null : Post::whereIn('id', $postIds)->withCount('likes')->orderByDesc('likes_count')->orderByDesc('id')->first();
        $favorite = Like::where('user_id', $user->id)->where('likeable_type', Post::class)->whereBetween('created_at', $between)
            ->select('reaction', DB::raw('COUNT(*) as total'))->groupBy('reaction')->orderByDesc('total')->first();

        $stats = [
            'posts' => $postIds->count(),
            'reactions_received' => (clone $reactionsReceived)->count(),
            'comments' => Comment::where('user_id', $user->id)->whereBetween('created_at', $between)->count(),
            'messages' => Message::where('sender_id', $user->id)->whereBetween('created_at', $between)->count(),
            'events' => EventRsvp::where('user_id', $user->id)->where('status', 'going')
                ->whereHas('event', fn ($query) => $query->whereBetween('starts_at', [$from, min($to, now())]))->count(),
            'groups' => GroupMember::where('user_id', $user->id)->where('status', 'approved')->whereBetween('created_at', $between)->count(),
            'friends' => DB::table('friendships')->where('status', 'accepted')
                ->where(fn ($query) => $query->where('requester_id', $user->id)->orWhere('addressee_id', $user->id))
                ->whereBetween('updated_at', $between)->count(),
            'votes' => PollVote::where('user_id', $user->id)->whereBetween('created_at', $between)->count(),
            'questions' => Question::where('user_id', $user->id)->whereBetween('created_at', $between)->count(),
            'answers' => Question::where('teacher_id', $user->id)->whereBetween('answered_at', $between)->count(),
            'tutoring_offers' => TutoringPost::withTrashed()->where('user_id', $user->id)->where('kind', 'offer')->whereBetween('created_at', $between)->count(),
        ];

        // The month they were busiest: posts and comments together.
        $months = collect(range(1, 12))->mapWithKeys(fn (int $month) => [$month => 0]);
        foreach ([Post::where('user_id', $user->id), Comment::where('user_id', $user->id)] as $query) {
            $query->whereBetween('created_at', $between)->pluck('created_at')
                ->each(function ($date) use (&$months) {
                    $months[$date->month] = $months[$date->month] + 1;
                });
        }
        $busiest = $months->max() > 0 ? $months->search($months->max()) : null;

        $earned = array_filter([
            'first_post' => $stats['posts'] >= 1,
            'storyteller' => $stats['posts'] >= 10,
            'crowd_pleaser' => $stats['reactions_received'] >= 25,
            'conversation' => $stats['comments'] >= 20,
            'regular' => $stats['events'] >= 3,
            'joiner' => $stats['groups'] >= 3,
            'friendly' => $stats['friends'] >= 5,
            'helper' => $stats['tutoring_offers'] >= 1,
            'curious' => $stats['questions'] >= 1,
            'voter' => $stats['votes'] >= 5,
            'answerer' => $stats['answers'] >= 5,
        ]);

        return [
            'year' => $year,
            'stats' => $stats,
            'top_post' => $topPost && $topPost->likes_count > 0 ? $topPost : null,
            'favorite_reaction' => $favorite ? (Like::REACTIONS[$favorite->reaction] ?? null) : null,
            'busiest_month' => $busiest ? Carbon::create($year, $busiest, 1)->format('F') : null,
            'badges' => collect(self::BADGES)
                ->map(fn (array $badge, string $key) => ['key' => $key, 'title' => $badge[0], 'description' => $badge[1], 'emoji' => $badge[2], 'earned' => isset($earned[$key])])
                ->values()->all(),
            'quiet' => array_sum($stats) === 0,
        ];
    }

    /** December and January: when the feed suggests looking back at the year. */
    public static function inSeason(): bool
    {
        return in_array(now()->month, [12, 1], true);
    }

    /** The year the feed suggests: this one in December, last year in January. */
    public static function seasonYear(): int
    {
        return now()->month === 1 ? now()->year - 1 : now()->year;
    }
}
