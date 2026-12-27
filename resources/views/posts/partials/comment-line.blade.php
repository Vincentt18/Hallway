{{-- One comment or reply: avatar, name, text, Reply, and Report on other people's comments.
     $replyTo is the top-level comment a reply goes under. --}}
<div class="flex gap-2">
    <x-avatar :user="$comment->author" size="xs" class="mt-0.5" />
    <p class="min-w-0 flex-1 break-words">
        <span class="font-semibold">{{ $comment->author->name }}</span> {{ $comment->body }}
        <button type="button" data-reply-comment="{{ $replyTo }}" class="ml-2 text-xs font-semibold text-primary-600 dark:text-primary-300">Reply</button>
        @if($comment->user_id !== auth()->id())
            <button type="button" data-report="comment" data-report-id="{{ $comment->id }}" class="ml-2 text-xs font-semibold text-slate-500 hover:text-rose-600 dark:text-slate-400 dark:hover:text-rose-300" aria-label="Report comment by {{ $comment->author->name }}">Report</button>
        @endif
    </p>
</div>
