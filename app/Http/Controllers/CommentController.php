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

    public function destroy(Comment $comment): JsonResponse
    {
        $this->authorize('delete', $comment);
        $comment->delete();

        return response()->json(['ok' => true]);
    }
}
