<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeedController extends Controller
{
    public function index(Request $request): View
    {
        $pinned = Post::with(['author', 'images'])
            ->withCount('likes')
            ->withExists(['likes as liked_by_me' => fn ($query) => $query->where('user_id', $request->user()->id)])
            ->visibleTo($request->user())
            ->where('is_pinned', true)
            ->latest()
            ->get();
        $posts = Post::with([
            'author', 'images',
            'comments' => fn ($query) => $query->whereNull('parent_id')->latest()->limit(10)->with(['author', 'replies.author']),
        ])
            ->withCount('likes')
            ->withExists(['likes as liked_by_me' => fn ($query) => $query->where('user_id', $request->user()->id)])
            ->visibleTo($request->user())
            ->where('is_pinned', false)
            ->latest()
            ->paginate(10);

        return view('feed.index', compact('pinned', 'posts'));
    }
}
