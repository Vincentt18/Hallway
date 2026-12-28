@props(['post','pinned'=>false])
@php
    $liked = (bool) ($post->liked_by_me ?? false);
    $myReaction = $liked ? ($post->my_reaction ?? \App\Models\Like::DEFAULT_REACTION) : null;
    $reactionCounts = $post->reactionCounts();
    $saved = (bool) ($post->saved_by_me ?? false);
    $viewer = auth()->user();
    $canPin = $post->is_announcement && ! $post->trashed() && ($viewer->isAdmin() || ($post->user_id === $viewer->id && $viewer->role !== 'student'));
    $receipt = \App\Support\AnnouncementViews::visibleTo($post, $viewer) && ! $post->isScheduled() ? \App\Support\AnnouncementViews::summary($post) : null;
    $commentCount = $post->comments_count ?? $post->comments->count();
    $canUpdate = auth()->user()->can('update', $post);
    $canDelete = auth()->user()->can('delete', $post);
    $canReport = $post->user_id !== auth()->id();
@endphp
<article data-feed-item class="rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900">
    <header class="flex items-start justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <x-avatar :user="$post->author" />
            <div class="min-w-0">
                <x-user-link :user="$post->author" class="font-semibold text-sm hover:text-primary-600 dark:hover:text-primary-300" />
                <p class="text-xs text-slate-500 dark:text-slate-400"><a href="{{ route('posts.show', $post) }}" class="hover:underline" title="{{ $post->postedAt()->format('M j, Y g:i A') }}">{{ $post->isScheduled() ? 'Goes out '.$post->publish_at->format('D, M j \a\t g:i A') : $post->postedAt()->diffForHumans() }}</a>@if($post->visibility === 'friends') · Friends only @endif</p>
            </div>
        </div>
        <div class="flex shrink-0 items-center gap-1">
            @if($post->audienceLabel())<span class="rounded-full bg-primary-50 px-2 py-1 text-[11px] font-bold text-primary-700 dark:bg-primary-500/15 dark:text-primary-200" title="Only students in {{ $post->audienceLabel() }} see this">For {{ $post->audienceLabel() }}</span>@endif
            @if($pinned)<span class="rounded-full bg-primary-500 px-2 py-1 text-[11px] font-bold tracking-wide text-white">OFFICIAL</span>@endif
            @if($canUpdate || $canDelete || $canReport || $canPin)
                <div x-data="dropdown" @click.outside="close" @keydown.escape="close" class="relative">
                    <button type="button" @click="toggle" class="grid h-9 w-9 place-items-center rounded-full text-slate-500 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white" aria-label="Post options" aria-haspopup="menu" x-bind:aria-expanded="open">
                        <x-icon name="more" />
                    </button>
                    <div x-show="open" x-cloak @click="close" role="menu" class="absolute right-0 z-20 mt-1 w-44 rounded-xl border border-slate-200 bg-white p-1 shadow-xl dark:border-slate-700 dark:bg-slate-900">
                        @if($canUpdate)
                            <button type="button" role="menuitem" data-edit-post="{{ $post->id }}" data-post-body="{{ e($post->body) }}" data-post-visibility="{{ $post->visibility }}" data-post-group="{{ $post->group_id }}" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm hover:bg-slate-100 dark:hover:bg-slate-800"><x-icon name="edit" class="h-4 w-4" />Edit post</button>
                        @endif
                        @if($canPin)
                            <form method="POST" action="{{ route('posts.pin', $post) }}">
                                @csrf
                                <input type="hidden" name="days" value="{{ $post->isPinnedNow() ? 0 : 7 }}">
                                <button role="menuitem" data-pin-post class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm hover:bg-slate-100 dark:hover:bg-slate-800"><x-icon name="pin" class="h-4 w-4" />{{ $post->isPinnedNow() ? 'Unpin' : 'Pin for a week' }}</button>
                            </form>
                        @endif
                        @if($canDelete)
                            <button type="button" role="menuitem" data-delete-post="{{ $post->id }}" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-slate-800"><x-icon name="trash" class="h-4 w-4" />Delete post</button>
                        @endif
                        @if($canReport)
                            <button type="button" role="menuitem" data-report="post" data-report-id="{{ $post->id }}" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm hover:bg-slate-100 dark:hover:bg-slate-800"><x-icon name="reports" class="h-4 w-4" />Report post</button>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </header>
    @if($post->isHidden() && $post->user_id === $viewer->id)
        <p class="mt-3 rounded-xl bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800 dark:bg-amber-500/10 dark:text-amber-200" data-post-hidden>Hidden while a school administrator looks at reports about it. Only you can see it for now.</p>
    @endif
    @if($post->isScheduled())
        <p class="mt-3 rounded-xl bg-sky-50 px-3 py-2 text-xs font-semibold text-sky-800 dark:bg-sky-500/10 dark:text-sky-200" data-post-scheduled>Scheduled: only you can see it until {{ $post->publish_at->format('D, M j \a\t g:i A') }}.</p>
    @endif
    @if($post->body)<p class="mt-3 whitespace-pre-wrap break-words text-sm leading-6 text-slate-700 dark:text-slate-200">{{ $post->body }}</p>@endif
    @if($post->images->count())
        <div class="mt-3 grid gap-2 {{ $post->images->count() > 1 ? 'grid-cols-2' : 'grid-cols-1' }}">
            @foreach($post->images as $image)<img src="{{ route('posts.image',$image) }}" alt="Post image" class="h-64 w-full rounded-xl object-cover">@endforeach
        </div>
    @endif
    @if($receipt)
        <a href="{{ route('posts.show', $post) }}#seen" class="mt-3 flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-primary-700 dark:text-slate-400 dark:hover:text-primary-300" data-receipt>
            <x-icon name="eye" class="h-4 w-4" />Seen by {{ $receipt['seen'] }} of {{ $receipt['total'] }} {{ Str::plural('student', $receipt['total']) }} {{ $receipt['label'] }}
            @if($post->isPinnedNow() && $post->pinned_until)<span class="font-normal">· pinned until {{ $post->pinned_until->format('D, M j') }}</span>@endif
        </a>
    @endif
    {{-- How many of each reaction ("👍 2 😂 1"); filled in again by feed.js after reacting. --}}
    <p data-reaction-summary class="mt-3 flex flex-wrap gap-x-3 gap-y-1 text-xs font-semibold text-slate-500 empty:hidden dark:text-slate-400">@foreach($reactionCounts as $reaction => $count)<span title="{{ \App\Models\Like::REACTIONS[$reaction]['label'] }}"><span aria-hidden="true">{{ \App\Models\Like::REACTIONS[$reaction]['emoji'] }}</span> {{ $count }}<span class="sr-only"> {{ \App\Models\Like::REACTIONS[$reaction]['label'] }}</span></span>@endforeach</p>
    <div class="mt-2 flex items-center gap-1 border-t border-slate-100 pt-2 text-sm dark:border-slate-800">
        {{-- A tap adds a heart, or takes your reaction away. The smiley next to it picks another reaction. --}}
        <button type="button" data-like-post="{{ $post->id }}" data-reaction="{{ $myReaction }}" aria-pressed="{{ $liked ? 'true' : 'false' }}" aria-label="Like" title="{{ $liked ? 'Remove your reaction' : 'React with a heart' }}"
                class="group flex items-center gap-1.5 rounded-lg px-3 py-2 font-semibold text-slate-500 hover:bg-slate-100 aria-pressed:text-rose-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:aria-pressed:text-rose-400">
            <x-icon name="heart" data-heart-icon class="h-5 w-5 group-aria-pressed:fill-current {{ $myReaction && $myReaction !== 'love' ? 'hidden' : '' }}" />
            <span data-reaction-emoji aria-hidden="true" class="text-lg leading-5 {{ $myReaction && $myReaction !== 'love' ? '' : 'hidden' }}">{{ $myReaction && $myReaction !== 'love' ? \App\Models\Like::REACTIONS[$myReaction]['emoji'] : '' }}</span>
            {{-- No "0": an empty heart says it already. --}}
            <span data-like-count class="empty:hidden">{{ ($post->likes_count ?? 0) ?: '' }}</span>
        </button>
        <div x-data="dropdown" @click.outside="close" @keydown.escape="close" class="relative">
            <button type="button" @click="toggle" class="grid h-9 w-9 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800" aria-label="Choose a reaction" aria-haspopup="true" x-bind:aria-expanded="open">
                <x-icon name="smile" class="h-5 w-5" />
            </button>
            <div x-show="open" x-cloak @click="close" class="absolute bottom-full left-0 z-20 mb-1 flex gap-1 rounded-full border border-slate-200 bg-white p-1 shadow-xl dark:border-slate-700 dark:bg-slate-900" role="group" aria-label="Reactions">
                @foreach(\App\Models\Like::REACTIONS as $reaction => $info)
                    <button type="button" data-react="{{ $post->id }}" data-reaction-choice="{{ $reaction }}" aria-pressed="{{ $myReaction === $reaction ? 'true' : 'false' }}" aria-label="{{ $info['label'] }}" title="{{ $info['label'] }}"
                            class="grid h-10 w-10 place-items-center rounded-full text-xl transition hover:scale-125 hover:bg-slate-100 aria-pressed:bg-primary-50 dark:hover:bg-slate-800 dark:aria-pressed:bg-primary-500/20"><span aria-hidden="true">{{ $info['emoji'] }}</span></button>
                @endforeach
            </div>
        </div>
        <button type="button" data-open-comment="{{ $post->id }}" aria-controls="comment-form-{{ $post->id }}" aria-expanded="false"
                class="flex items-center gap-1.5 rounded-lg px-3 py-2 font-semibold text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800">
            <x-icon name="comment" class="h-5 w-5" />
            <span data-comment-count="{{ $commentCount }}">{{ $commentCount ? $commentCount.' '.Str::plural('comment', $commentCount) : 'Comment' }}</span>
        </button>
        <button type="button" data-save-post="{{ $post->id }}" aria-pressed="{{ $saved ? 'true' : 'false' }}" aria-label="Save post" title="{{ $saved ? 'Remove from Saved' : 'Save for later' }}"
                class="group ml-auto flex items-center gap-1.5 rounded-lg px-3 py-2 font-semibold text-slate-500 hover:bg-slate-100 aria-pressed:text-primary-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:aria-pressed:text-primary-300">
            <x-icon name="bookmark" class="h-5 w-5 group-aria-pressed:fill-current" />
            <span data-save-label class="hidden sm:inline">{{ $saved ? 'Saved' : 'Save' }}</span>
        </button>
    </div>
    <div class="{{ $post->comments->isNotEmpty() ? 'mt-2' : '' }} space-y-2" data-comments="{{ $post->id }}">
        @include('posts.partials.comments', ['comments' => $post->comments])
    </div>
    @if(($post->top_level_comments_count ?? 0) > $post->comments->count())
        <button type="button" data-load-comments="{{ route('posts.comments.index', $post) }}" data-comments-target="{{ $post->id }}"
                class="mt-2 text-xs font-semibold text-primary-600 hover:underline dark:text-primary-300">View all {{ $commentCount }} comments</button>
    @endif
    {{-- Opens with the Comment or Reply buttons, so the feed isn't a column of empty boxes. --}}
    <form method="POST" action="{{ route('posts.comments.store',$post) }}" data-comment-form="{{ $post->id }}" id="comment-form-{{ $post->id }}" class="mt-3 hidden gap-2">
        @csrf
        <input type="hidden" name="parent_id" value="">
        <input name="body" aria-label="Write a comment" required maxlength="2000" placeholder="Write a comment..." class="min-w-0 flex-1 rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800">
        <button class="rounded-xl bg-primary-500 px-4 text-sm font-semibold text-white hover:bg-primary-600">Send</button>
    </form>
</article>
