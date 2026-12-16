@props(['post','pinned'=>false])
<article data-feed-item class="rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900">
    <header class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <span class="grid h-10 w-10 place-items-center rounded-full bg-primary-100 text-sm font-bold text-primary-700">{{ strtoupper(substr($post->author->name, 0, 1)) }}</span>
            <div>
                <a href="{{ route('profile.show',$post->author) }}" class="font-semibold text-sm hover:text-primary-600">{{ $post->author->name }}</a>
                <p class="text-xs text-slate-400">{{ $post->created_at->diffForHumans() }}</p>
            </div>
        </div>
        @if($pinned)<span class="rounded-full bg-primary-500 px-2 py-1 text-xs font-bold text-white">OFFICIAL</span>@endif
    </header>
    @if($post->body)<p class="mt-4 whitespace-pre-wrap text-sm leading-6 text-slate-700 dark:text-slate-200">{{ $post->body }}</p>@endif
    @if($post->images->count())
        <div class="mt-4 grid gap-2 {{ $post->images->count() > 1 ? 'grid-cols-2' : 'grid-cols-1' }}">
            @foreach($post->images as $image)<img src="{{ route('posts.image',$image) }}" alt="Post image" class="h-64 w-full rounded-xl object-cover">@endforeach
        </div>
    @endif
    <div class="mt-4 flex items-center gap-5 border-t border-slate-100 pt-3 text-sm dark:border-slate-800">
        @php($liked=(bool) ($post->liked_by_me ?? false))
        <button type="button" data-like-post="{{ $post->id }}" class="font-semibold {{ $liked ? 'text-primary-600' : 'text-slate-500' }}">♡ <span data-like-count>{{ $post->likes_count ?? 0 }}</span></button>
        <span class="text-slate-500">{{ $post->comments->count() }} comments</span>
        @can('update',$post)<button type="button" data-edit-post="{{ $post->id }}" data-post-body="{{ e($post->body) }}" data-post-visibility="{{ $post->visibility }}" data-post-group="{{ $post->group_id }}" class="ml-auto text-xs text-primary-600">Edit</button>@endcan
        @can('delete',$post)<button type="button" data-delete-post="{{ $post->id }}" class="text-xs text-rose-500">Delete</button>@endcan
        <button type="button" data-report="post" data-report-id="{{ $post->id }}" class="text-xs text-slate-400">Report</button>
    </div>
    <div class="mt-3 space-y-2" data-comments="{{ $post->id }}">
        @foreach($post->comments as $comment)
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
    </div>
    <form method="POST" action="{{ route('posts.comments.store',$post) }}" data-comment-form="{{ $post->id }}" class="mt-3 flex gap-2">
        @csrf
        <input type="hidden" name="parent_id" value="">
        <input name="body" required maxlength="2000" placeholder="Write a comment..." class="min-w-0 flex-1 rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800">
        <button class="rounded-xl bg-slate-100 px-3 text-sm font-semibold dark:bg-slate-800">Send</button>
    </form>
</article>
