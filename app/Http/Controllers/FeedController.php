<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Poll;
use App\Models\Post;
use App\Support\AnnouncementViews;
use App\Support\FriendSuggestions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeedController extends Controller
{
    /** The tabs above the feed, by their ?show= value. */
    public const FILTERS = [
        'all' => 'All',
        'announcements' => 'Announcements',
        'friends' => 'Friends',
        'groups' => 'My groups',
    ];

    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = array_key_exists($request->query('show'), self::FILTERS) ? $request->query('show') : 'all';
        $groupIds = $user->groups()->wherePivot('status', 'approved')->pluck('groups.id');

        $narrow = fn (Builder $query) => match ($filter) {
            'announcements' => $query->where('is_announcement', true),
            'friends' => $query->whereIn('user_id', $user->friendIds()),
            'groups' => $query->whereIn('group_id', $groupIds),
            default => $query,
        };

        // Pinned posts stay on top of the main feed only, until their pin ends; a filtered tab
        // is just that kind of post. Scheduled posts wait in their author's Scheduled box.
        $pinned = $filter === 'all'
            ? Post::forCards($user)->visibleTo($user)->published()->currentlyPinned()->newestFirst()->get()
            : collect();
        $posts = Post::forCards($user)
            ->visibleTo($user)
            ->published()
            ->when($filter === 'all', fn ($query) => $query->notCurrentlyPinned())
            ->tap($narrow)
            ->newestFirst()
            ->paginate(10)
            ->withQueryString();
        AnnouncementViews::record($user, $pinned->concat($posts->items()));

        $scheduled = $user->role === 'student'
            ? collect()
            : Post::where('user_id', $user->id)->where('publish_at', '>', now())->orderBy('publish_at')->get();

        return view('feed.index', [
            'pinned' => $pinned,
            'posts' => $posts,
            'scheduled' => $scheduled,
            'filter' => $filter,
            ...$this->sidebar($request, $groupIds->all()),
        ]);
    }

    /** What the column beside the feed shows. */
    private function sidebar(Request $request, array $groupIds): array
    {
        $user = $request->user();

        // Soonest first, including events already under way today.
        $upcoming = Event::where('starts_at', '>=', now()->startOfDay())->orderBy('starts_at')->limit(4)->get();
        // When nothing is planned, the most recent event, so the box is never blank.
        $lastEvent = $upcoming->isEmpty() ? Event::where('starts_at', '<', now()->startOfDay())->latest('starts_at')->first() : null;

        $myGroups = $user->groups()
            ->wherePivot('status', 'approved')
            ->withCount(['posts as recent_posts_count' => fn ($query) => $query->where('created_at', '>=', now()->subWeek())])
            ->orderByDesc('recent_posts_count')
            ->orderBy('name')
            ->limit(5)
            ->get();

        // Polls still open that this user hasn't answered, to vote on right here.
        $openPolls = Poll::with(['options' => fn ($query) => $query->withCount('votes')])
            ->withCount('votes')
            ->where(fn ($query) => $query->whereNull('closes_at')->orWhere('closes_at', '>', now()))
            ->whereDoesntHave('votes', fn ($query) => $query->where('user_id', $user->id))
            ->latest()
            ->limit(2)
            ->get();

        return [
            'upcoming' => $upcoming,
            'lastEvent' => $lastEvent,
            'myGroups' => $myGroups,
            'groupCount' => count($groupIds),
            'openPolls' => $openPolls,
            'people' => FriendSuggestions::for($user, 3),
        ];
    }
}
