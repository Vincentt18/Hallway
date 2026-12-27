<?php

namespace App\Http\Controllers;

use App\Http\Requests\Comment\StoreCommentRequest;
use App\Models\BannedWord;
use App\Models\Comment;
use App\Models\ContentFlag;
use App\Models\Post;
use App\Notifications\PostActivityNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CommentController extends Controller
{
    /**
     * Every comment on a post, for the "View all comments" button. Returns the list
     * rendered by the same Blade partial the post card uses, so escaping is identical.
     */
    public function index(Request $request, Post $post): JsonResponse
    {
        abort_unless(
            Post::visibleTo($request->user())->whereKey($post->id)->exists(),
            403,
        );
        $comments = $post->comments()->threads()->get();

        return response()->json([
            'html' => view('posts.partials.comments', ['comments' => $comments])->render(),
            'count' => $comments->count() + $comments->sum(fn (Comment $comment) => $comment->replies->count()),
        ]);
    }

    public function store(StoreCommentRequest $request, Post $post): JsonResponse
    {
        abort_unless(
            Post::visibleTo($request->user())->whereKey($post->id)->exists(),
            403,
        );
        $body = trim($request->validated('body'));
        $word = BannedWord::detect($body);
        if ($word && $word->severity === 'block') {
            throw ValidationException::withMessages(['body' => 'This comment contains language that is not allowed.']);
        }
        $parentId = $request->validated('parent_id');
        if ($parentId) {
            abort_unless(
                $post->comments()->whereKey($parentId)->exists(),
                422,
                'The reply must belong to this post.',
            );
        }
        $comment = $post->comments()->create([
            'user_id' => $request->user()->id,
            'parent_id' => $parentId,
            'body' => $body,
        ]);
        $comment->load('author');
        $warning = $word && $word->severity === 'warn';
        if ($warning) {
            ContentFlag::raise($comment, $request->user(), $word->word);
        }
        if ($post->user_id !== $request->user()->id && ! $post->author->isDeletedPlaceholder()) {
            $post->author->notify(new PostActivityNotification($request->user(), $post, 'comment'));
        }

        return response()->json([
            'ok' => true,
            'warning' => $warning,
            'comment' => ['id' => $comment->id, 'body' => $comment->body, 'author' => $comment->author->name],
            // Rendered the same way as existing comments, avatar included.
            'html' => view('posts.partials.comment-line', [
                'comment' => $comment,
                'replyTo' => $comment->parent_id ?? $comment->id,
            ])->render(),
        ], 201);
    }

    /**
     * Lets the author fix a comment in the first few minutes after posting. The comment is
     * marked "edited", and the same language rules apply as when posting.
     */
    public function update(Request $request, Comment $comment): JsonResponse
    {
        abort_unless(
            $comment->post && Post::visibleTo($request->user())->whereKey($comment->post_id)->exists(),
            403,
        );
        abort_unless(
            $comment->canBeEditedBy($request->user()),
            403,
            'Comments can only be edited in the first '.Comment::EDIT_MINUTES.' minutes after posting.',
        );
        $body = trim((string) $request->validate(['body' => ['required', 'string', 'max:2000']])['body']);
        if ($body === '') {
            throw ValidationException::withMessages(['body' => 'A comment cannot be empty.']);
        }
        $word = BannedWord::detect($body);
        if ($word && $word->severity === 'block') {
            throw ValidationException::withMessages(['body' => 'This comment contains language that is not allowed.']);
        }

        if ($body !== $comment->body) {
            $comment->update(['body' => $body, 'edited_at' => now()]);
        }
        $warning = $word && $word->severity === 'warn';
        if ($warning) {
            ContentFlag::raise($comment, $request->user(), $word->word);
        }
        $comment->load('author');

        return response()->json([
            'ok' => true,
            'warning' => $warning,
            'html' => view('posts.partials.comment-line', [
                'comment' => $comment,
                'replyTo' => $comment->parent_id ?? $comment->id,
            ])->render(),
        ]);
    }

    public function destroy(Comment $comment): JsonResponse
    {
        $this->authorize('delete', $comment);
        // Replies go with the comment they answer: on their own they would be hidden anyway,
        // but still counted on the post.
        $removed = 1 + $comment->replies()->count();
        $comment->replies()->get()->each->delete();
        $comment->delete();

        return response()->json(['ok' => true, 'removed' => $removed]);
    }
}
