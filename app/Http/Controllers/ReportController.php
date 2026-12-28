<?php

namespace App\Http\Controllers;

use App\Http\Requests\Report\StoreReportRequest;
use App\Models\ActivityLog;
use App\Models\Comment;
use App\Models\Event;
use App\Models\GroupFile;
use App\Models\LostFoundItem;
use App\Models\Message;
use App\Models\Post;
use App\Models\Question;
use App\Models\Report;
use App\Models\SchoolGroup;
use App\Models\TutoringPost;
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
        'lost_found' => LostFoundItem::class,
        'event' => Event::class,
        'group' => SchoolGroup::class,
        'group_file' => GroupFile::class,
        'question' => Question::class,
        'tutoring' => TutoringPost::class,
    ];

    /**
     * Sends something to the administrators' Reports page. People can only report what they
     * can see (a chat message only from inside that chat, a group file only as a member of
     * the group), never their own content, and a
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
            if ($item instanceof Post) {
                $this->hideIfReportedOften($item);
            }
        }

        return response()->json([
            'ok' => true,
            'message' => $duplicate
                ? 'You already reported this. An administrator will look at it soon.'
                : 'Thanks. Your report was sent to the school administrators.',
        ]);
    }

    /**
     * A student's post reported by several different people is hidden from everyone but its
     * author until an administrator reviews it (closing the reports shows it again, unless the
     * post is deleted). Staff posts stay up: school announcements can't be voted off.
     */
    private function hideIfReportedOften(Post $post): void
    {
        $threshold = (int) config('moderation.auto_hide_reports');
        if ($threshold < 1 || $post->isHidden() || in_array($post->author->role, ['teacher', 'admin'], true)) {
            return;
        }
        $reporters = Report::where('reportable_type', Post::class)->where('reportable_id', $post->id)
            ->where('status', 'open')->distinct()->count('reporter_id');
        if ($reporters >= $threshold) {
            $post->update(['hidden_at' => now()]);
            ActivityLog::create([
                'user_id' => null,
                'action' => 'auto_hid_post',
                'subject_type' => Post::class,
                'subject_id' => $post->id,
                'metadata' => ['open_reports' => $reporters],
            ]);
        }
    }

    private function canSee(User $reporter, Model $item): bool
    {
        return match (true) {
            $item instanceof Message => $item->conversation?->users()->whereKey($reporter->id)->exists() ?? false,
            $item instanceof Comment => $item->post && Post::visibleTo($reporter)->whereKey($item->post_id)->exists(),
            $item instanceof Post => Post::visibleTo($reporter)->whereKey($item->id)->exists(),
            // Unanswered questions are only seen by whoever asked, the teacher and administrators.
            $item instanceof Question => Question::visibleTo($reporter)->whereKey($item->id)->exists(),
            // Shared files are only listed for the group's approved members.
            $item instanceof GroupFile => $reporter->groups()
                ->wherePivot('group_id', $item->group_id)->wherePivot('status', 'approved')->exists(),
            default => true, // Lost & found items, tutoring posts, events and groups are listed for everyone
        };
    }

    private function ownerId(Model $item): ?int
    {
        return match (true) {
            $item instanceof User => $item->id,
            $item instanceof Message => $item->sender_id,
            $item instanceof Event => $item->creator_id,
            $item instanceof SchoolGroup => $item->owner_id,
            $item instanceof GroupFile => $item->uploaded_by,
            default => $item->user_id,
        };
    }
}
