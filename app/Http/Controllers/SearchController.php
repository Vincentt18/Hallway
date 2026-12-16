<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Post;
use App\Models\SchoolGroup;
use App\Models\User;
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

        if ($query !== '') {
            $users = User::where('status', 'approved')
                ->where(fn ($q) => $q->where('name', 'like', "%{$query}%")->orWhere('student_id', 'like', "%{$query}%"))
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
            $groups = SchoolGroup::where('name', 'like', "%{$query}%")->limit(20)->get();
            $posts = Post::visibleTo($request->user())
                ->with('author')
                ->where('body', 'like', "%{$query}%")
                ->latest()
                ->limit(20)
                ->get();
            $events = Event::where(fn ($q) => $q->where('title', 'like', "%{$query}%")->orWhere('location', 'like', "%{$query}%"))
                ->latest('starts_at')->limit(20)->get();
        }

        return view('search.index', compact('query', 'users', 'groups', 'posts', 'events'));
    }
}
