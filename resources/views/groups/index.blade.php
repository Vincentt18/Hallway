<x-app-layout>
    @php($canCreate = in_array(auth()->user()->role, ['teacher', 'admin']))
    <div class="mx-auto max-w-5xl">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold">Groups</h1>
            @if($canCreate)
                <a href="{{ route('groups.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-primary-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-600"><x-icon name="plus" class="h-4 w-4" />Create group</a>
            @endif
        </div>

        <form method="GET" action="{{ route('groups.index') }}" role="search" class="mt-4">
            <label class="relative block max-w-md">
                <span class="pointer-events-none absolute inset-y-0 left-3 grid place-items-center text-slate-400 dark:text-slate-500"><x-icon name="search" class="h-4 w-4" /></span>
                <input type="search" name="q" value="{{ $search }}" aria-label="Find groups" placeholder="Find clubs, classes and teams" class="h-11 w-full rounded-xl border-slate-200 bg-white pl-9 text-sm dark:border-slate-700 dark:bg-slate-900">
            </label>
        </form>

        @if($groups->isEmpty())
            <div class="mt-5 rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                @if($search !== '')
                    <x-empty-state icon="search" :title="'No groups match “'.$search.'”'">
                        <x-slot:description>Check the spelling or try a shorter name.</x-slot:description>
                        <a href="{{ route('groups.index') }}" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold dark:border-slate-700">Show all groups</a>
                    </x-empty-state>
                @else
                    <x-empty-state icon="groups" title="No groups yet">
                        <x-slot:description>{{ $canCreate ? 'Start the first club, class or team for your school.' : 'Clubs, classes and teams will appear here once a teacher creates them.' }}</x-slot:description>
                        @if($canCreate)
                            <a href="{{ route('groups.create') }}" class="rounded-xl bg-primary-500 px-4 py-2 text-sm font-semibold text-white">Create group</a>
                        @endif
                    </x-empty-state>
                @endif
            </div>
        @else
            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($groups as $group)
                    <article class="flex flex-col rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                        <div class="flex items-center gap-2">
                            <span class="rounded-full bg-primary-50 px-2 py-1 text-xs font-bold text-primary-700 dark:bg-primary-500/20 dark:text-primary-200">{{ ucfirst($group->type) }}</span>
                            @if($group->is_private)<span class="rounded-full bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Private</span>@endif
                        </div>
                        <h2 class="mt-3 font-bold">{{ $group->name }}</h2>
                        <p class="mt-2 line-clamp-3 flex-1 text-sm text-slate-500 dark:text-slate-400">{{ $group->description }}</p>
                        <div class="mt-4 flex items-center justify-between">
                            <span class="text-xs text-slate-500 dark:text-slate-400">{{ $group->members_count }} {{ Str::plural('member', $group->members_count) }}</span>
                            @if($joinedIds->contains($group->id))
                                <a href="{{ route('groups.show',$group) }}" class="rounded-lg bg-primary-50 px-3 py-2 text-xs font-bold text-primary-700 hover:bg-primary-100 dark:bg-primary-500/20 dark:text-primary-200 dark:hover:bg-primary-500/30">Open group</a>
                            @else
                                <button type="button" data-group-join="{{ $group->id }}" class="rounded-lg bg-primary-500 px-3 py-2 text-xs font-bold text-white hover:bg-primary-600">{{ $group->is_private ? 'Ask to join' : 'Join' }}</button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-6">{{ $groups->links() }}</div>
        @endif
    </div>
</x-app-layout>
