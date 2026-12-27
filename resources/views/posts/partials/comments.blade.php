{{-- Top-level comments with their replies. Used by the post card and by the "View all comments" endpoint.
     Comments by someone the viewer blocked, or who blocked them, are left out (with their replies). --}}
@php($blocked = auth()->check() ? \App\Support\Blocks::idsFor(auth()->user()) : [])
@foreach($comments as $comment)
    @continue(in_array((int) $comment->user_id, $blocked, true))
    <div class="rounded-xl bg-slate-50 px-3 py-2 text-sm dark:bg-slate-800">
        @include('posts.partials.comment-line', ['comment' => $comment, 'replyTo' => $comment->id])
        @foreach($comment->replies as $reply)
            @continue(in_array((int) $reply->user_id, $blocked, true))
            <div class="ml-9 mt-2 border-l-2 border-slate-200 pl-3 dark:border-slate-700">
                @include('posts.partials.comment-line', ['comment' => $reply, 'replyTo' => $comment->id])
            </div>
        @endforeach
    </div>
@endforeach
