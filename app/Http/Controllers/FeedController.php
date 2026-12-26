<?php

namespace App\Http\Controllers;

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

        return view('feed.index', compact('pinned', 'posts'));
    }
}
