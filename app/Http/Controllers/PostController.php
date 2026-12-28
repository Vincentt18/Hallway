<?php

namespace App\Http\Controllers;

use App\Http\Requests\Post\StorePostRequest;
use App\Models\BannedWord;
use App\Models\ContentFlag;
use App\Models\Like;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\SchoolGroup;
use App\Notifications\PostActivityNotification;
use App\Support\AnnouncementViews;
use App\Support\ImageSanitizer;
use App\Support\Media;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PostController extends Controller
{
    /** One post on its own page, with all of its comments: where notifications about it lead. */
    public function show(Request $request, Post $post): View
    {
        $viewer = $request->user();
        $post = Post::forCards($viewer)
            ->visibleTo($viewer)
            ->with(['group', 'comments' => fn ($comments) => $comments->threads()])
            ->whereKey($post->id)
            ->firstOrFail();
        AnnouncementViews::record($viewer, [$post]);
        // The author and administrators see who the announcement hasn't reached yet.
        $notSeen = AnnouncementViews::visibleTo($post, $viewer) && ! $post->isScheduled()
            ? AnnouncementViews::notSeen($post)
            : collect();

        return view('posts.show', compact('post', 'notSeen'));
    }

    public function update(StorePostRequest $request, Post $post): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $post);
        $body = trim((string) $request->validated('body'));
        $word = BannedWord::detect($body);
        if ($word && $word->severity === 'block') {
            throw ValidationException::withMessages(['body' => 'This post contains language that is not allowed.']);
        }
        $post->update([
            'body' => $body ?: null,
            'link' => $request->validated('link'),
        ]);
        $warning = $word && $word->severity === 'warn';
        if ($warning && ! $post->author->isDeletedPlaceholder()) {
            ContentFlag::raise($post, $post->author, $word->word);
        }

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'post_id' => $post->id, 'warning' => $warning])
            : redirect()->route('dashboard')->with('status', $warning
                ? 'Post updated. A moderator will review the wording.'
                : 'Post updated.');
    }

    public function store(StorePostRequest $request, ImageSanitizer $images): JsonResponse|RedirectResponse
    {
        $body = trim((string) $request->validated('body'));
        $groupId = $request->validated('group_id');
        $group = null;
        if ($groupId) {
            $group = SchoolGroup::findOrFail($groupId);
            abort_unless(
                $group->members()->wherePivot('user_id', $request->user()->id)->wherePivot('status', 'approved')->exists(),
                403,
            );
            if ($group->is_private) {
                $request->merge(['visibility' => 'group']);
            }
        }
        $visibility = $request->validated('visibility');
        if ($group?->is_private) {
            $visibility = 'group';
        }
        $word = BannedWord::detect($body);
        if ($word && $word->severity === 'block') {
            throw ValidationException::withMessages(['body' => 'This post contains language that is not allowed.']);
        }
        $warning = $word && $word->severity === 'warn';

        // Clean and store the photos before the post exists, so a photo that can't be read
        // leaves no half-made post behind.
        $private = $visibility !== 'public' || $groupId !== null;
        $disk = $private ? Media::privateDisk() : Media::publicDisk();
        $paths = [];
        try {
            foreach ((array) $request->file('images', []) as $index => $image) {
                $paths[] = $images->store($image, $private ? 'posts-private' : 'posts', $disk, "images.{$index}");
            }
        } catch (ValidationException $exception) {
            Storage::disk($disk)->delete($paths);
            throw $exception;
        }

        // Only staff announcements to the whole school can be narrowed to one grade or section.
        $staff = $request->user()->role !== 'student';
        $announcement = $request->boolean('is_announcement') && $staff;
        $audienceGrade = $announcement && $visibility === 'public' && ! $groupId ? $request->validated('audience_grade') : null;
        $audienceSection = $audienceGrade ? $request->validated('audience_section') : null;
        // Staff can write a post now and have it go out later; a pin counts from then.
        $publishAt = $staff && $request->validated('publish_at') ? Carbon::parse($request->validated('publish_at')) : null;
        $pinDays = $announcement ? (int) ($request->validated('pin_days') ?? 7) : 0;

        $post = Post::create([
            'user_id' => $request->user()->id,
            'group_id' => $request->validated('group_id'),
            'body' => $body ?: null,
            'link' => $request->validated('link'),
            'visibility' => $visibility,
            'is_announcement' => $announcement,
            'is_pinned' => $pinDays > 0,
            'pinned_until' => $pinDays > 0 ? ($publishAt ?? now())->copy()->addDays($pinDays) : null,
            'publish_at' => $publishAt,
            'audience_grade' => $audienceGrade ?: null,
            'audience_section' => $audienceSection ? trim($audienceSection) : null,
        ]);
        foreach ($paths as $index => $path) {
            $post->images()->create(['path' => $path, 'sort_order' => $index]);
        }
        if ($warning) {
            ContentFlag::raise($post, $request->user(), $word->word);
        }

        $redirect = $group
            ? redirect()->route('groups.show', $group)
            : redirect()->route('dashboard');

        // The browser keeps an unsent draft of the post box until the post is saved.
        $draft = preg_replace('/[^a-z0-9-]/', '', (string) $request->input('_draft'));
        if ($draft !== '') {
            $redirect->with('cleared_draft', $draft);
        }

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'post_id' => $post->id, 'warning' => $warning], 201)
            : $redirect->with('status', match (true) {
                $publishAt !== null => 'Scheduled for '.$publishAt->format('D, M j \a\t g:i A').'. It will go out by itself then.'.($warning ? ' A moderator will review the wording.' : ''),
                $warning => 'Post shared. A moderator will review the wording.',
                default => 'Post shared successfully.',
            });
    }

    public function destroy(Post $post): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $post);
        $post->delete(); // its photos go with it (MediaCleanup)

        return request()->expectsJson()
            ? response()->json(['ok' => true])
            : redirect()->route('dashboard')->with('status', 'Post deleted.');
    }

    public function image(Request $request, PostImage $image)
    {
        $post = $image->post()->first();
        abort_unless($post && Post::visibleTo($request->user())->whereKey($post->id)->exists(), 403);
        $disk = str_starts_with($image->path, 'posts-private/')
            || $post->visibility !== 'public'
            || $post->group_id !== null
            ? Media::privateDisk()
            : Media::publicDisk();

        return Media::respond($disk, $image->path);
    }

    /**
     * Reacts to a post. Without a reaction it works like the old Like button: a heart if you
     * hadn't reacted, or takes your reaction away if you had. With one (like, love, haha,
     * wow) it sets your reaction, or takes it away if it was already that one.
     */
    public function toggleLike(Request $request, Post $post): JsonResponse
    {
        abort_unless(
            Post::visibleTo($request->user())->whereKey($post->id)->exists(),
            403,
        );
        $validated = $request->validate(['reaction' => ['nullable', 'string', Rule::in(array_keys(Like::REACTIONS))]]);
        $chosen = $validated['reaction'] ?? null;
        $like = $post->likes()->where('user_id', $request->user()->id)->first();

        if ($like && ($chosen === null || $like->reaction === $chosen)) {
            $like->delete();
            $reaction = null;
        } elseif ($like) {
            $like->update(['reaction' => $chosen]);
            $reaction = $chosen;
        } else {
            $reaction = $chosen ?? Like::DEFAULT_REACTION;
            try {
                $post->likes()->create(['user_id' => $request->user()->id, 'reaction' => $reaction]);
            } catch (UniqueConstraintViolationException) {
                // A double click: the first one already reacted.
                $reaction = $post->likes()->where('user_id', $request->user()->id)->value('reaction');
            }
        }
        $liked = $reaction !== null;

        // Notify only the first time someone reacts to a post, so reacting again and again can't flood the author.
        if ($liked && ! $like && $post->user_id !== $request->user()->id && ! $post->author->isDeletedPlaceholder()) {
            $alreadyNotified = $post->author->notifications()
                ->where('type', PostActivityNotification::class)
                ->where('data->type', 'like')
                ->where('data->post_id', $post->id)
                ->where('data->actor_id', $request->user()->id)
                ->exists();
            if (! $alreadyNotified) {
                $post->author->notify(new PostActivityNotification($request->user(), $post, 'like', $reaction));
            }
        }

        $counts = $post->likes()->selectRaw('reaction, COUNT(*) as total')->groupBy('reaction')->pluck('total', 'reaction');

        return response()->json([
            'ok' => true,
            'liked' => $liked,
            'reaction' => $reaction,
            'count' => (int) $counts->sum(),
            // In the order they are offered, without the ones nobody used.
            'reactions' => collect(Like::REACTIONS)->map(fn (array $info, string $key) => [
                'reaction' => $key, 'emoji' => $info['emoji'], 'label' => $info['label'], 'count' => (int) ($counts[$key] ?? 0),
            ])->filter(fn (array $item) => $item['count'] > 0)->values(),
        ]);
    }

    /** Sends a scheduled post out straight away. */
    public function publishNow(Request $request, Post $post): RedirectResponse
    {
        abort_unless($post->user_id === $request->user()->id || $request->user()->isAdmin(), 403);
        if ($post->isScheduled()) {
            $shift = $post->pinned_until ? $post->publish_at->diffInSeconds($post->pinned_until) : null;
            $post->update([
                'publish_at' => now(),
                'pinned_until' => $shift !== null ? now()->addSeconds((int) $shift) : $post->pinned_until,
            ]);
        }

        return redirect()->route('dashboard')->with('status', 'Posted. Everyone it\'s meant for can see it now.');
    }

    /**
     * Pins an announcement to the top of the feed of everyone it's for (a grade, a section or
     * the whole school) for a number of days, or takes the pin off (days = 0).
     */
    public function pin(Request $request, Post $post): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($post->is_announcement && ($user->isAdmin() || ($post->user_id === $user->id && $user->role !== 'student')), 403);
        $days = (int) $request->validate(['days' => ['required', 'integer', Rule::in([0, ...array_keys(Post::PIN_DAYS)])]])['days'];
        $post->update([
            'is_pinned' => $days > 0,
            'pinned_until' => $days > 0 ? (($post->isScheduled() ? $post->publish_at : now())->copy()->addDays($days)) : null,
        ]);
        $message = $days > 0 ? 'Pinned until '.$post->pinned_until->format('D, M j').'.' : 'Unpinned. It now sits in the feed by its date.';

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'pinned' => $days > 0, 'message' => $message])
            : back()->with('status', $message);
    }

    /** Bookmarks a post for later, or takes the bookmark away. */
    public function toggleSave(Request $request, Post $post): JsonResponse
    {
        abort_unless(Post::visibleTo($request->user())->whereKey($post->id)->exists(), 403);
        try {
            $saved = $request->user()->savedPosts()->toggle([$post->id])['attached'] !== [];
        } catch (UniqueConstraintViolationException) {
            $saved = true; // a double click: the first one already saved it
        }

        return response()->json([
            'ok' => true,
            'saved' => $saved,
            'message' => $saved ? 'Saved. Find it under Saved in the menu.' : 'Removed from Saved.',
        ]);
    }

    /** The posts you saved, newest saved first, leaving out any you can no longer see. */
    public function saved(Request $request): View
    {
        $viewer = $request->user();
        $posts = $viewer->savedPosts()
            ->visibleTo($viewer)
            ->forCards($viewer)
            ->orderByPivot('created_at', 'desc')
            ->orderByDesc('saved_posts.id')
            ->paginate(10);

        return view('posts.saved', compact('posts'));
    }
}
