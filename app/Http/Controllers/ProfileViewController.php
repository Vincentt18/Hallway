<?php

namespace App\Http\Controllers;

use App\Models\Friendship;
use App\Models\User;
use App\Support\Blocks;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ProfileViewController extends Controller
{
    public function show(User $user): View|Response
    {
        $viewer = request()->user();
        if ($viewer->id !== $user->id && Blocks::between($viewer, $user)) {
            // Whoever blocked can unblock from here; the other person just sees nothing.
            return $viewer->hasBlocked($user)
                ? response()->view('profile.blocked', ['user' => $user])
                : response()->view('profile.unavailable', [], 404);
        }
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

        $stats = [
            'friends' => Friendship::where('status', 'accepted')
                ->where(fn ($q) => $q->where('requester_id', $user->id)->orWhere('addressee_id', $user->id))
                ->count(),
            'groups' => $user->groups()->wherePivot('status', 'approved')->count(),
            'posts' => $posts->total(),
        ];

        return view('profile.show', compact('user', 'posts', 'stats'));
    }
}
