<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeedController extends Controller
{
    public function index(Request $request): View
    {
        $pinned = Post::forCards($request->user())
            ->visibleTo($request->user())
            ->where('is_pinned', true)
            ->latest()
            ->get();
        $posts = Post::forCards($request->user())
            ->visibleTo($request->user())
            ->where('is_pinned', false)
            ->latest()
            ->paginate(10);

        // Soonest first, including events already under way today.
        $upcoming = Event::where('starts_at', '>=', now()->startOfDay())
            ->orderBy('starts_at')
            ->limit(5)
            ->get();

        return view('feed.index', compact('pinned', 'posts', 'upcoming'));
    }
}
