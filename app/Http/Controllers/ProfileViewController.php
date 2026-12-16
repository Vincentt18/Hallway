<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

class ProfileViewController extends Controller
{
    public function show(User $user): View
    {
        $viewer = request()->user();
        abort_if($user->profile_privacy === 'only_me' && $viewer->id !== $user->id, 403);
        abort_if($user->profile_privacy === 'friends' && ! $viewer->isFriendOf($user), 403);
        $posts = $user->posts()
            ->visibleTo($viewer)
            ->with(['images', 'author', 'comments.author', 'comments.replies.author'])
            ->withCount('likes')
            ->withExists(['likes as liked_by_me' => fn ($query) => $query->where('user_id', $viewer->id)])
            ->latest()
            ->paginate(10);

        return view('profile.show', compact('user', 'posts'));
    }
}
