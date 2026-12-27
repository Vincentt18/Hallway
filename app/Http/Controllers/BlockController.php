<?php

namespace App\Http\Controllers;

use App\Models\Friendship;
use App\Models\User;
use App\Support\Blocks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BlockController extends Controller
{
    /** Blocks someone. Any friendship or friend request between the two ends; they aren't told. */
    public function store(Request $request, User $user): RedirectResponse
    {
        $viewer = $request->user();
        if (! Blocks::canBlock($viewer, $user)) {
            return back()->with('error', $user->id === $viewer->id
                ? "You can't block yourself."
                : "Teachers and administrators can't be blocked. If something is wrong, use Report so the school can help.");
        }

        $viewer->blockedUsers()->syncWithoutDetaching([$user->id]);
        Friendship::where(fn ($q) => $q->where('requester_id', $viewer->id)->where('addressee_id', $user->id))
            ->orWhere(fn ($q) => $q->where('requester_id', $user->id)->where('addressee_id', $viewer->id))
            ->delete();
        Blocks::forget($viewer, $user);

        return redirect()->route('dashboard')->with('status', "You blocked {$user->name}. They won't be told, and you can unblock them in Settings.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $request->user()->blockedUsers()->detach($user->id);
        Blocks::forget($request->user(), $user);

        return back()->with('status', "You unblocked {$user->name}.");
    }
}
