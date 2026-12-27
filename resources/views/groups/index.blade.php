<x-app-layout>
    @php($canCreate = in_array(auth()->user()->role, ['teacher', 'admin']))
    <x-page title="Groups" description="Clubs, classes and teams at your school.">
        @if($canCreate)
            <x-slot:actions>
                <a href="{{ route('groups.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-primary-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-600"><x-icon name="plus" class="h-4 w-4" />Create group</a>
            </x-slot:actions>
        @endif

        <form method="GET" action="{{ route('groups.index') }}" role="search" data-no-busy class="mt-5">
            <label class="relative block max-w-md">
                <span class="pointer-events-none absolute inset-y-0 left-3 grid place-items-center text-slate-400 dark:text-slate-500"><x-icon name="search" class="h-4 w-4" /></span>
                <input type="search" name="q" value="{{ $search }}" aria-label="Find groups" placeholder="Find clubs, classes and teams" class="h-11 w-full rounded-xl border-slate-200 bg-white pl-9 text-sm dark:border-slate-700 dark:bg-slate-900">
            </label>
        </form>

        @if($myGroups->isNotEmpty())
            <section class="mt-6" aria-labelledby="my-groups-title">
                <h2 id="my-groups-title" class="text-lg font-bold">My groups</h2>
                <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($myGroups as $group)
                        @include('groups.partials.card')
                    @endforeach
                </div>
            </section>
        @endif

        <section class="mt-6" aria-labelledby="group-list-title">
            @if($search !== '')
                <h2 id="group-list-title" class="text-lg font-bold">Results for “{{ $search }}”</h2>
            @elseif($myGroups->isNotEmpty())
                <h2 id="group-list-title" class="text-lg font-bold">Discover</h2>
                <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">Groups you haven't joined yet.</p>
            @else
                <h2 id="group-list-title" class="sr-only">All groups</h2>
            @endif

            @if($groups->isEmpty())
                <div class="mt-3 rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                    @if($search !== '')
                        <x-empty-state icon="search" :title="'No groups match “'.$search.'”'">
                            <x-slot:description>Check the spelling or try a shorter name.</x-slot:description>
                            <a href="{{ route('groups.index') }}" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold dark:border-slate-700">Show all groups</a>
                        </x-empty-state>
                    @elseif($myGroups->isNotEmpty())
                        <x-empty-state icon="groups" title="You're in every group" compact>
                            <x-slot:description>{{ $canCreate ? 'Start a new club, class or team when you need one.' : 'New groups will show up here when teachers create them.' }}</x-slot:description>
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
                <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($groups as $group)
                        @include('groups.partials.card')
                    @endforeach
                </div>
                <div class="mt-6">{{ $groups->links() }}</div>
            @endif
        </section>
    </x-page>
</x-app-layout>
