<?php

namespace App\Http\Controllers;

use App\Models\Friendship;
use App\Models\User;
use App\Notifications\FriendRequestNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class FriendController extends Controller
{
    public function index(): View
    {
        $user = request()->user();
        $incoming = Friendship::with('requester')->whereHas('requester')->where('addressee_id', $user->id)->where('status', 'pending')->latest()->get();
        $outgoing = Friendship::with('addressee')->whereHas('addressee')->where('requester_id', $user->id)->where('status', 'pending')->latest()->get();

        $friendIds = Friendship::where('status', 'accepted')
            ->where(fn ($q) => $q->where('requester_id', $user->id)->orWhere('addressee_id', $user->id))
            ->get()
            ->map(fn ($friendship) => $friendship->requester_id === $user->id ? $friendship->addressee_id : $friendship->requester_id);

        $excluded = $friendIds->toBase()
            ->concat([$user->id])
            ->concat($incoming->pluck('requester_id'))
            ->concat($outgoing->pluck('addressee_id'))
            ->unique()
            ->values();
        $suggestions = User::whereNotIn('id', $excluded)
            ->where('status', 'approved')
            ->where(fn ($q) => $q->where('grade', $user->grade)->orWhere('section', $user->section))
            ->limit(12)
            ->get();

        $friends = User::whereIn('id', $friendIds)->get();

        return view('friends.index', compact('incoming', 'outgoing', 'suggestions', 'friends'));
    }

    public function send(User $user): JsonResponse
    {
        abort_if($user->id === request()->user()->id, 422);
        $existing = Friendship::where(fn ($q) => $q
            ->where(fn ($q) => $q->where('requester_id', request()->user()->id)->where('addressee_id', $user->id))
            ->orWhere(fn ($q) => $q->where('requester_id', $user->id)->where('addressee_id', request()->user()->id)))
            ->first();

        if ($existing) {
            return response()->json(['ok' => false, 'message' => 'A friendship request already exists.'], 422);
        }

        Friendship::create([
            'requester_id' => request()->user()->id,
            'addressee_id' => $user->id,
            'status' => 'pending',
        ]);
        // At most one notification per sender per day, so request/cancel cycles can't flood the recipient.
        $notifiedRecently = $user->notifications()
            ->where('type', FriendRequestNotification::class)
            ->where('data->sender_id', request()->user()->id)
            ->where('created_at', '>=', now()->subDay())
            ->exists();
        if (! $notifiedRecently) {
            $user->notify(new FriendRequestNotification(request()->user()));
        }

        return response()->json(['ok' => true, 'status' => 'pending']);
    }

    public function respond(Friendship $friendship, string $status): JsonResponse
    {
        abort_unless($friendship->addressee_id === request()->user()->id, 403);
        abort_unless(in_array($status, ['accepted', 'declined'], true), 422);
        $friendship->update(['status' => $status]);

        return response()->json(['ok' => true, 'status' => $status]);
    }

    public function remove(User $user): JsonResponse
    {
        Friendship::where(fn ($q) => $q
            ->where(fn ($q) => $q->where('requester_id', request()->user()->id)->where('addressee_id', $user->id))
            ->orWhere(fn ($q) => $q->where('requester_id', $user->id)->where('addressee_id', request()->user()->id)))
            ->delete();

        return response()->json(['ok' => true, 'status' => 'none']);
    }
}
