<?php

namespace App\Http\Controllers;

use App\Http\Requests\Report\StoreReportRequest;
use App\Models\Comment;
use App\Models\Message;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    private const TYPES = [
        'post' => Post::class,
        'comment' => Comment::class,
        'user' => User::class,
        'message' => Message::class,
    ];

    /**
     * Sends something to the administrators' Reports page. People can only report what they
     * can see (a chat message only from inside that chat), never their own content, and a
     * second report of the same thing while the first is still open isn't added again.
     */
    public function store(StoreReportRequest $request): JsonResponse
    {
        $reporter = $request->user();
        $class = self::TYPES[$request->string('type')->toString()] ?? null;
        $item = $class ? $class::find($request->integer('id')) : null;
        abort_unless($item && $this->canSee($reporter, $item), 422, "That couldn't be found. It may have been deleted.");
        abort_if($this->ownerId($item) === $reporter->id, 422, "You can't report your own content.");

        $duplicate = Report::where('reporter_id', $reporter->id)
            ->where('reportable_type', $class)
            ->where('reportable_id', $item->getKey())
            ->where('status', 'open')
            ->exists();
        if (! $duplicate) {
            Report::create([
                'reporter_id' => $reporter->id,
                'reportable_type' => $class,
                'reportable_id' => $item->getKey(),
                'reason' => $request->validated('reason'),
                'details' => $request->validated('details'),
            ]);
        }

        return response()->json([
            'ok' => true,
            'message' => $duplicate
                ? 'You already reported this. An administrator will look at it soon.'
                : 'Thanks. Your report was sent to the school administrators.',
        ]);
    }

    private function canSee(User $reporter, Model $item): bool
    {
        return match (true) {
            $item instanceof Message => $item->conversation?->users()->whereKey($reporter->id)->exists() ?? false,
            $item instanceof Comment => $item->post && Post::visibleTo($reporter)->whereKey($item->post_id)->exists(),
            $item instanceof Post => Post::visibleTo($reporter)->whereKey($item->id)->exists(),
            default => true,
        };
    }

    private function ownerId(Model $item): ?int
    {
        return match (true) {
            $item instanceof User => $item->id,
            $item instanceof Message => $item->sender_id,
            default => $item->user_id,
        };
    }
}
