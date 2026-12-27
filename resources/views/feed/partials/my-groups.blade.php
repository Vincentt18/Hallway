<section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
    <div class="flex items-center justify-between">
        <h2 class="font-bold">Your groups</h2>
        <a href="{{ route('groups.index') }}" class="text-xs font-semibold text-primary-700 hover:underline dark:text-primary-300">{{ $myGroups->isEmpty() ? 'Find groups' : 'See all' }}</a>
    </div>
    @forelse($myGroups as $group)
        <a href="{{ route('groups.show', $group) }}" class="-mx-2 mt-2 flex items-center gap-3 rounded-xl p-2 hover:bg-slate-50 dark:hover:bg-slate-800">
            <x-group-tile :group="$group" size="sm" />
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-semibold">{{ $group->name }}</span>
                <span class="block text-xs text-slate-500 dark:text-slate-400">{{ $group->recent_posts_count ? $group->recent_posts_count.' new '.Str::plural('post', $group->recent_posts_count).' this week' : 'No new posts this week' }}</span>
            </span>
            @if($group->recent_posts_count)<span class="h-2 w-2 shrink-0 rounded-full bg-primary-500" aria-hidden="true"></span>@endif
        </a>
    @empty
        <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">Join a club, class or team to see its posts here.</p>
    @endforelse
    @if($groupCount > $myGroups->count())
        <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">and {{ $groupCount - $myGroups->count() }} more</p>
    @endif
</section>
