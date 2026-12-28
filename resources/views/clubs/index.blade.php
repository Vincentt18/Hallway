<x-app-layout :title="'Clubs'">
    <x-page title="Clubs" description="The school's official clubs and organisations: who runs them, when they meet, and how to join.">
        @if(auth()->user()->isAdmin())
            <x-slot:actions>
                <a href="{{ route('groups.create') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800">Add a club</a>
            </x-slot:actions>
        @endif

        <x-list-search class="mt-5" :action="route('clubs.index')" :value="$search" label="Search clubs" placeholder="Search club names and descriptions" />

        <div class="mt-5 grid items-start gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse($clubs as $club)
                @php $status = $memberships->get($club->id); @endphp
                <article class="flex flex-col rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900" data-club="{{ $club->id }}">
                    <div class="flex items-start gap-3">
                        <x-group-tile :group="$club" />
                        <div class="min-w-0 flex-1">
                            <h2 class="font-bold leading-snug"><a href="{{ route('groups.show', $club) }}" class="hover:underline">{{ $club->name }}</a></h2>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"><span class="font-semibold text-primary-700 dark:text-primary-300">Official {{ $club->type === 'club' ? 'club' : $club->type }}</span> · {{ $club->members_count }} {{ Str::plural('member', $club->members_count) }}</p>
                        </div>
                    </div>
                    <p class="mt-3 line-clamp-3 text-sm text-slate-600 dark:text-slate-300">{{ $club->description ?: 'No description yet.' }}</p>
                    <dl class="mt-3 space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                        @if($club->meeting_times)
                            <div class="flex items-start gap-1.5"><dt><x-icon name="events" class="h-4 w-4" /><span class="sr-only">Meets</span></dt><dd class="font-semibold">{{ $club->meeting_times }}</dd></div>
                        @endif
                        <div class="flex items-start gap-1.5"><dt><x-icon name="user" class="h-4 w-4" /><span class="sr-only">Adviser</span></dt><dd>Adviser: {{ $club->owner->name }}</dd></div>
                    </dl>
                    @if($club->officers->isNotEmpty())
                        <ul class="mt-3 flex flex-wrap gap-2" aria-label="Officers">
                            @foreach($club->officers as $officer)
                                <li class="flex items-center gap-1.5 rounded-full bg-slate-100 py-0.5 pl-0.5 pr-2.5 text-xs dark:bg-slate-800">
                                    <x-avatar :user="$officer" size="xs" /><span><span class="font-semibold">{{ $officer->name }}</span> · {{ $officer->pivot->officer_title }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="mt-4 flex-1"></div>
                    @if($status === 'approved')
                        <a href="{{ route('groups.show', $club) }}" class="rounded-xl bg-primary-50 px-3 py-2 text-center text-sm font-bold text-primary-700 hover:bg-primary-100 dark:bg-primary-500/20 dark:text-primary-200 dark:hover:bg-primary-500/30">You're a member · Open</a>
                    @elseif($status === 'pending')
                        <span class="rounded-xl bg-slate-100 px-3 py-2 text-center text-sm font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Request sent</span>
                    @else
                        <button type="button" data-group-join="{{ $club->id }}" class="rounded-xl bg-primary-500 px-3 py-2 text-sm font-bold text-white hover:bg-primary-600">{{ $club->is_private ? 'Request to join' : 'Join' }}</button>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl bg-white shadow-sm sm:col-span-2 lg:col-span-3 dark:bg-slate-900">
                    <x-empty-state icon="groups" :title="$search !== '' ? 'No clubs match “'.$search.'”' : 'No official clubs yet'">
                        <x-slot:description>{{ auth()->user()->isAdmin() ? 'Open a group, choose Edit group and tick “Official club” to list it here.' : 'When the school lists its official clubs, you can find and join them here.' }}</x-slot:description>
                        <a href="{{ route('groups.index') }}" class="rounded-xl bg-primary-500 px-4 py-2 text-sm font-semibold text-white">Browse all groups</a>
                    </x-empty-state>
                </div>
            @endforelse
        </div>
        @if($clubs->hasPages())<div class="mt-6">{{ $clubs->links() }}</div>@endif
    </x-page>
</x-app-layout>
