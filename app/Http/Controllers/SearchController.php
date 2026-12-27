<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Friendship;
use App\Models\LostFoundItem;
use App\Models\Poll;
use App\Models\Post;
use App\Models\SchoolGroup;
use App\Models\User;
use App\Support\Blocks;
use App\Support\Like;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $query = trim((string) $request->string('q'));
        $users = collect();
        $groups = collect();
        $posts = collect();
        $events = collect();
        $lostFound = collect();
        $polls = collect();

        if ($query !== '') {
            // Student IDs are school records: only staff can find people by them. Students
            // search by name, so nobody can match names to IDs by trying partial IDs.
            $staff = in_array($request->user()->role, ['teacher', 'admin'], true);
            $users = User::where('status', 'approved')
                ->whereNotIn('id', Blocks::idsFor($request->user()))
                ->where(function ($q) use ($query, $staff) {
                    Like::contains($q, 'name', $query);
                    if ($staff) {
                        Like::contains($q, 'student_id', $query, 'or');
                    }
                })
                ->where(function ($q) use ($request) {
                    $q->where('profile_privacy', 'everyone')
                        ->orWhere('id', $request->user()->id)
                        ->orWhere(function ($q) use ($request) {
                            $q->where('profile_privacy', 'friends')
                                ->where(function ($friends) use ($request) {
                                    $friends->whereHas('sentFriendRequests', fn ($friendship) => $friendship
                                        ->where('status', 'accepted')
                                        ->where('addressee_id', $request->user()->id))
                                        ->orWhereHas('receivedFriendRequests', fn ($friendship) => $friendship
                                            ->where('status', 'accepted')
                                            ->where('requester_id', $request->user()->id));
                                });
                        });
                })
                ->limit(20)
                ->get();
            $groups = Like::contains(SchoolGroup::query(), 'name', $query)->limit(20)->get();
            $posts = Post::visibleTo($request->user())
                ->with('author')
                ->where(fn ($q) => Like::contains($q, 'posts.body', $query))
                ->latest()
                ->limit(20)
                ->get();
            $events = Event::where(fn ($q) => Like::contains(Like::contains($q, 'title', $query), 'location', $query, 'or'))
                ->latest('starts_at')->limit(20)->get();
            $lostFound = LostFoundItem::where(fn ($q) => Like::contains(
                Like::contains(Like::contains($q, 'title', $query), 'description', $query, 'or'),
                'location', $query, 'or',
            ))
                // Still-missing things first; claimed ones are back with their owner.
                ->orderByRaw("CASE WHEN status = 'claimed' THEN 1 ELSE 0 END")
                ->latest()->limit(6)->get();
            $polls = Poll::where(fn ($q) => Like::contains($q, 'question', $query)
                ->orWhereHas('options', fn ($options) => Like::contains($options, 'label', $query)))
                ->latest()->limit(6)->get();
        }

        // Each person's friend status in one query instead of one per result.
        $viewer = $request->user();
        $ids = $users->pluck('id');
        $friendStatuses = Friendship::where(fn ($q) => $q
            ->where(fn ($q) => $q->where('requester_id', $viewer->id)->whereIn('addressee_id', $ids))
            ->orWhere(fn ($q) => $q->where('addressee_id', $viewer->id)->whereIn('requester_id', $ids)))
            ->get()
            ->keyBy(fn (Friendship $f) => $f->requester_id === $viewer->id ? $f->addressee_id : $f->requester_id);
        $friendStatuses = $users->mapWithKeys(fn (User $user) => [$user->id => [
            'status' => $viewer->friendStatusFrom($user, $friendStatuses->get($user->id)),
            'friendship' => $friendStatuses->get($user->id),
        ]])->all();

        return view('search.index', compact('query', 'users', 'groups', 'posts', 'events', 'lostFound', 'polls', 'friendStatuses'));
    }
}
