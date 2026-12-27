<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ProfileViewController extends Controller
{
    public function show(User $user): View|Response
    {
        $viewer = request()->user();
        $hidden = match ($user->profile_privacy) {
            'only_me' => $viewer->id !== $user->id,
            'friends' => ! $viewer->isFriendOf($user),
            default => false,
        };
        if ($hidden) {
            // Still a 403, but a page that says why and offers a friend request, not a dead end.
            return response()->view('profile.private', ['user' => $user], 403);
        }
        $posts = $user->posts()
            ->visibleTo($viewer)
            ->forCards($viewer)
            ->latest()
            ->paginate(10);

        return view('profile.show', compact('user', 'posts'));
    }
}
