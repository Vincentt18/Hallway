<?php

namespace App\Http\Controllers;

use App\Http\Requests\Message\SendMessageRequest;
use App\Models\Conversation;
use App\Models\Message;
use App\Support\ImageSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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
            'messages' => $messages->map(fn ($message) => [
                'id' => $message->id,
                'body' => $message->body,
                'image_url' => $message->image ? route('messages.image', $message) : null,
                'sender_id' => $message->sender_id,
                'sender' => $message->sender->name,
                'created_at' => $message->created_at->diffForHumans(),
            ]),
        ]);
    }

    public function store(SendMessageRequest $request, Conversation $conversation, ImageSanitizer $images): JsonResponse
    {
        $this->ensureMember($request, $conversation);
        abort_if($conversation->isClosedFor($request->user()), 422, 'This account has been deleted.');

        $message = $conversation->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => trim((string) $request->validated('body')),
            'image' => $request->hasFile('image')
                ? $images->store($request->file('image'), 'messages', 'local', 'image')
                : null,
        ]);

        $conversation->touch();

        return response()->json([
            'ok' => true,
            'message' => [
                'id' => $message->id,
                'body' => $message->body,
                'sender_id' => $message->sender_id,
                'sender' => $request->user()->name,
                'image_url' => $message->image ? route('messages.image', $message) : null,
                'created_at' => $message->created_at->diffForHumans(),
            ],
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
        abort_unless($message->image && Storage::disk('local')->exists($message->image), 404);

        return Storage::disk('local')->response($message->image);
    }
}
