<?php

namespace App\Http\Controllers;

use App\Http\Requests\Message\SendMessageRequest;
use App\Models\Conversation;
use App\Models\Message;
use App\Support\Blocks;
use App\Support\ImageSanitizer;
use App\Support\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function fetch(Request $request, Conversation $conversation): JsonResponse
    {
        $this->ensureMember($request, $conversation);
        $conversation->users()->updateExistingPivot($request->user()->id, ['last_read_at' => now()]);

        $messages = $conversation->messages()
            ->with('sender')
            ->when($request->integer('after'), fn ($query, $after) => $query->where('id', '>', $after))
            ->latest('id')
            ->limit(50)
            ->get()
            ->reverse()
            ->values();

        return response()->json([
            'messages' => $messages->map(fn (Message $message) => $message->toChatArray()),
            'seen' => $conversation->seenLabelFor($request->user()),
        ]);
    }

    public function store(SendMessageRequest $request, Conversation $conversation, ImageSanitizer $images): JsonResponse
    {
        $this->ensureMember($request, $conversation);
        abort_if($conversation->isClosedFor($request->user()), 422, 'This account has been deleted.');
        $other = $conversation->isDirect() ? $conversation->otherParticipant($request->user()) : null;
        abort_if($other && Blocks::between($request->user(), $other), 422, "You can't send messages in this chat.");

        $message = $conversation->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => trim((string) $request->validated('body')),
            'image' => $request->hasFile('image')
                ? $images->store($request->file('image'), 'messages', Media::privateDisk(), 'image')
                : null,
        ]);

        $conversation->touch();

        return response()->json([
            'ok' => true,
            'message' => $message->setRelation('sender', $request->user())->toChatArray(),
        ], 201);
    }

    private function ensureMember(Request $request, Conversation $conversation): void
    {
        abort_unless(
            $conversation->users()->where('users.id', $request->user()->id)->exists(),
            403,
        );
    }

    public function image(Request $request, Message $message)
    {
        $this->ensureMember($request, $message->conversation);
        abort_unless($message->image, 404);

        return Media::respond(Media::privateDisk(), $message->image);
    }
}
