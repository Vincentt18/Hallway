<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConversationController extends Controller
{
    public function index(Request $request): View
    {
        $conversations = $request->user()->conversations()
            ->with(['users', 'latestMessage.sender'])
            ->withCount(['messages as unread_count' => function ($query) use ($request) {
                $query->where('sender_id', '!=', $request->user()->id)
                    ->whereRaw(
                        'messages.created_at > COALESCE((SELECT last_read_at FROM conversation_user WHERE conversation_id = conversations.id AND user_id = ?), ?)',
                        [$request->user()->id, '1970-01-01 00:00:00'],
                    );
            }])
            ->latest('updated_at')
            ->get();

        return view('messages.index', compact('conversations'));
    }

    public function direct(Request $request, User $user): JsonResponse
    {
        abort_if($request->user()->id === $user->id, 422);
        if ($user->message_privacy === 'none') {
            abort(403, 'This user is not accepting messages.');
        }
        if ($user->message_privacy === 'friends') {
            $isFriend = Friendship::where('status', 'accepted')
                ->where(fn ($q) => $q
                    ->where(fn ($q) => $q->where('requester_id', $request->user()->id)->where('addressee_id', $user->id))
                    ->orWhere(fn ($q) => $q->where('requester_id', $user->id)->where('addressee_id', $request->user()->id)))
                ->exists();
            abort_unless($isFriend, 403, 'Only friends can message this user.');
        }

        $conversation = $request->user()->conversations()
            ->where('type', 'direct')
            ->whereHas('users', fn ($query) => $query->where('users.id', $user->id))
            ->first();

        if (! $conversation) {
            $conversation = Conversation::create(['type' => 'direct']);
            $conversation->users()->attach([$request->user()->id, $user->id]);
        }

        return response()->json(['ok' => true, 'conversation_id' => $conversation->id]);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        abort_unless($conversation->users()->where('users.id', $request->user()->id)->exists(), 403);
        $conversation->load(['users', 'messages.sender']);

        $conversation->users()->updateExistingPivot($request->user()->id, [
            'last_read_at' => now(),
        ]);

        return view('messages.show', compact('conversation'));
    }
}
