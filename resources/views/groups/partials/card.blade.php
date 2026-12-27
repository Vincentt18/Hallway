{{-- One group in the list. The button says what it will do: Open, Join, Request to join, or
     that a request is waiting. --}}
@php
    $joined = $joinedIds->contains($group->id);
    $pending = $pendingIds->contains($group->id);
@endphp
<article class="flex flex-col rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
    <div class="flex items-start gap-3">
        <x-group-tile :group="$group" />
        <div class="min-w-0 flex-1">
            <h3 class="font-bold leading-snug"><a href="{{ route('groups.show', $group) }}" class="hover:underline">{{ $group->name }}</a></h3>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ ucfirst($group->type) }} · {{ $group->is_private ? 'Private' : 'Public' }}</p>
        </div>
    </div>
    <p class="mt-3 line-clamp-2 flex-1 text-sm text-slate-600 dark:text-slate-300">{{ $group->description ?: 'No description yet.' }}</p>
    @if($group->recent_posts_count)
        <p class="mt-2 text-xs font-semibold text-primary-700 dark:text-primary-300">{{ $group->recent_posts_count }} new {{ Str::plural('post', $group->recent_posts_count) }} this week</p>
    @endif
    <div class="mt-4 flex items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-2">
            @if($group->members->isNotEmpty())
                <div class="flex -space-x-1" aria-hidden="true">
                    @foreach($group->members as $member)
                        <x-avatar :user="$member" size="xs" class="ring-2 ring-white dark:ring-slate-900" />
                    @endforeach
                </div>
            @endif
            <span class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $group->members_count }} {{ Str::plural('member', $group->members_count) }}</span>
        </div>
        @if($joined)
            <a href="{{ route('groups.show', $group) }}" class="shrink-0 rounded-lg bg-primary-50 px-3 py-2 text-xs font-bold text-primary-700 hover:bg-primary-100 dark:bg-primary-500/20 dark:text-primary-200 dark:hover:bg-primary-500/30">Open</a>
        @elseif($pending)
            <span class="shrink-0 rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Request sent</span>
        @else
            <button type="button" data-group-join="{{ $group->id }}" class="shrink-0 rounded-lg bg-primary-500 px-3 py-2 text-xs font-bold text-white hover:bg-primary-600">{{ $group->is_private ? 'Request to join' : 'Join' }}</button>
        @endif
    </div>
</article>
