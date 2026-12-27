{{-- One comment or reply: avatar, name, text, Reply, Edit on your own comment for its first
     few minutes, Delete on your own comment (admins on any), and Report on other people's comments. $replyTo is the top-level comment a
     reply goes under. --}}
<div class="flex gap-2" data-comment="{{ $comment->id }}">
    <x-avatar :user="$comment->author" size="xs" class="mt-0.5" />
    <p class="min-w-0 flex-1 break-words">
        <span class="font-semibold">{{ $comment->author->name }}</span> <span data-comment-body>{{ $comment->body }}</span>
        @if($comment->edited_at)
            <span class="text-xs text-slate-500 dark:text-slate-400" title="Edited {{ $comment->edited_at->format('M j, g:i A') }}">· edited</span>
        @endif
        <button type="button" data-reply-comment="{{ $replyTo }}" class="ml-2 text-xs font-semibold text-primary-600 dark:text-primary-300">Reply</button>
        @if($comment->canBeEditedBy(auth()->user()))
            <button type="button" data-edit-comment="{{ $comment->id }}" data-edit-until="{{ $comment->created_at->addMinutes(\App\Models\Comment::EDIT_MINUTES)->getTimestampMs() }}" class="ml-2 text-xs font-semibold text-slate-500 hover:text-primary-600 dark:text-slate-400 dark:hover:text-primary-300">Edit</button>
        @endif
        @can('delete', $comment)
            <button type="button" data-delete-comment="{{ $comment->id }}" class="ml-2 text-xs font-semibold text-slate-500 hover:text-rose-600 dark:text-slate-400 dark:hover:text-rose-300" aria-label="Delete comment by {{ $comment->author->name }}">Delete</button>
        @endcan
        @if($comment->user_id !== auth()->id())
            <button type="button" data-report="comment" data-report-id="{{ $comment->id }}" class="ml-2 text-xs font-semibold text-slate-500 hover:text-rose-600 dark:text-slate-400 dark:hover:text-rose-300" aria-label="Report comment by {{ $comment->author->name }}">Report</button>
        @endif
    </p>
</div>
