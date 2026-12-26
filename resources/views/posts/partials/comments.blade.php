{{-- Top-level comments with their replies. Used by the post card and by the "View all comments" endpoint. --}}
@foreach($comments as $comment)
    <div class="rounded-xl bg-slate-50 px-3 py-2 text-sm dark:bg-slate-800">
        @include('posts.partials.comment-line', ['comment' => $comment, 'replyTo' => $comment->id])
        @foreach($comment->replies as $reply)
            <div class="ml-9 mt-2 border-l-2 border-slate-200 pl-3 dark:border-slate-700">
                @include('posts.partials.comment-line', ['comment' => $reply, 'replyTo' => $comment->id])
            </div>
        @endforeach
    </div>
@endforeach
