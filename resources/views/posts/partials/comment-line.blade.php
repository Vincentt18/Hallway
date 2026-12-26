{{-- One comment or reply: avatar, name and text. $replyTo is the top-level comment a reply goes under. --}}
<div class="flex gap-2">
    <x-avatar :user="$comment->author" size="xs" class="mt-0.5" />
    <p class="min-w-0 flex-1 break-words">
        <span class="font-semibold">{{ $comment->author->name }}</span> {{ $comment->body }}
        <button type="button" data-reply-comment="{{ $replyTo }}" class="ml-2 text-xs font-semibold text-primary-600 dark:text-primary-300">Reply</button>
    </p>
</div>
