<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConversationController extends Controller
{
    public function index(Request $request): View
    {
        $conversations = $this->conversationList($request->user());

        // People the user can start a chat with: their friends who accept messages.
        $contacts = User::whereIn('id', $request->user()->friendIds())
            ->where('status', 'approved')
            ->where('message_privacy', '!=', 'none')
            ->orderBy('name')
            ->limit(20)
            ->get();

        return view('messages.index', compact('conversations', 'contacts'));
    }

    /**
     * Open (or create) the direct chat with $user. Works as a plain form post, which
     * redirects to the chat, and as a JSON request, which returns the conversation id.
     */
    public function direct(Request $request, User $user): JsonResponse|RedirectResponse
    {
        abort_if($request->user()->id === $user->id, 422);
        if (! $user->canBeMessagedBy($request->user())) {
            $message = $user->message_privacy === 'friends'
                ? 'Only friends can message this user.'
                : 'This user is not accepting messages.';
            abort_if($request->expectsJson(), 403, $message);

            return back()->with('error', $message);
        }

        $conversation = $request->user()->conversations()
            ->where('type', 'direct')
            ->whereHas('users', fn ($query) => $query->where('users.id', $user->id))
            ->first();

        if (! $conversation) {
            $conversation = Conversation::create(['type' => 'direct']);
            $conversation->users()->attach([$request->user()->id, $user->id]);
        }

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'conversation_id' => $conversation->id])
            : redirect()->route('messages.show', $conversation);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        abort_unless($conversation->users()->where('users.id', $request->user()->id)->exists(), 403);
        $conversation->load(['users', 'messages.sender']);

        $conversation->users()->updateExistingPivot($request->user()->id, [
            'last_read_at' => now(),
        ]);

        // Listed beside the open chat on wide screens; read after marking this chat as read.
        $conversations = $this->conversationList($request->user());

        return view('messages.show', compact('conversation', 'conversations'));
    }

    /**
     * The user's chats, most recently active first, with the last message and how many are unread.
     *
     * @return Collection<int, Conversation>
     */
    private function conversationList(User $user): Collection
    {
        return $user->conversations()
            ->with(['users', 'latestMessage.sender'])
            ->withCount(['messages as unread_count' => function ($query) use ($user) {
                $query->where('sender_id', '!=', $user->id)
                    ->whereRaw(
                        'messages.created_at > COALESCE((SELECT last_read_at FROM conversation_user WHERE conversation_id = conversations.id AND user_id = ?), ?)',
                        [$user->id, '1970-01-01 00:00:00'],
                    );
            }])
            ->latest('updated_at')
            ->get();
    }
}
