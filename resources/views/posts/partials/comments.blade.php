{{-- Top-level comments with their replies. Used by the post card and by the "View all comments" endpoint. --}}
@foreach($comments as $comment)
    <div class="rounded-xl bg-slate-50 px-3 py-2 text-sm dark:bg-slate-800">
        <span class="font-semibold">{{ $comment->author->name }}</span> {{ $comment->body }}
        <button type="button" data-reply-comment="{{ $comment->id }}" class="ml-2 text-xs text-primary-600">Reply</button>
        @foreach($comment->replies as $reply)
            <div class="ml-5 mt-2 border-l-2 border-slate-200 pl-3 dark:border-slate-700">
                <span class="font-semibold">{{ $reply->author->name }}</span> {{ $reply->body }}
                <button type="button" data-reply-comment="{{ $comment->id }}" class="ml-2 text-xs text-primary-600">Reply</button>
            </div>
        @endforeach
    </div>
@endforeach
