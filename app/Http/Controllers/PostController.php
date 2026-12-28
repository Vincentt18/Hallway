<?php

namespace App\Http\Controllers;

use App\Http\Requests\Post\StorePostRequest;
use App\Models\BannedWord;
use App\Models\ContentFlag;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\SchoolGroup;
use App\Notifications\PostActivityNotification;
use App\Support\ImageSanitizer;
use App\Support\Media;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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

        return view('posts.show', compact('post'));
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
        $announcement = $request->boolean('is_announcement') && $request->user()->role !== 'student';
        $audienceGrade = $announcement && $visibility === 'public' && ! $groupId ? $request->validated('audience_grade') : null;
        $audienceSection = $audienceGrade ? $request->validated('audience_section') : null;

        $post = Post::create([
            'user_id' => $request->user()->id,
            'group_id' => $request->validated('group_id'),
            'body' => $body ?: null,
            'link' => $request->validated('link'),
            'visibility' => $visibility,
            'is_announcement' => $announcement,
            'is_pinned' => $announcement,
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
            : $redirect->with('status', $warning
                ? 'Post shared. A moderator will review the wording.'
                : 'Post shared successfully.');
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

    public function toggleLike(Post $post): JsonResponse
    {
        abort_unless(
            Post::visibleTo(request()->user())->whereKey($post->id)->exists(),
            403,
        );
        $like = $post->likes()->where('user_id', request()->user()->id)->first();
        $liked = $like === null;
        if ($like) {
            $like->delete();
        } else {
            try {
                $post->likes()->firstOrCreate(['user_id' => request()->user()->id]);
            } catch (UniqueConstraintViolationException) {
                $liked = false;
            }
        }
        // Notify only the first time someone likes a post, so like/unlike repeatedly can't flood the author.
        if ($liked && $post->user_id !== request()->user()->id && ! $post->author->isDeletedPlaceholder()) {
            $alreadyNotified = $post->author->notifications()
                ->where('type', PostActivityNotification::class)
                ->where('data->type', 'like')
                ->where('data->post_id', $post->id)
                ->where('data->actor_id', request()->user()->id)
                ->exists();
            if (! $alreadyNotified) {
                $post->author->notify(new PostActivityNotification(request()->user(), $post, 'like'));
            }
        }

        return response()->json(['ok' => true, 'liked' => $liked, 'count' => $post->likes()->count()]);
    }
}
