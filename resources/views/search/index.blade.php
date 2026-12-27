<x-app-layout>
    <x-page title="Search" description="Find people, groups, posts and events.">
        <form action="{{ route('search') }}" method="GET" class="mt-5 flex gap-2">
            <input type="search" name="q" value="{{ $query }}" aria-label="Search" placeholder="Search students, groups, posts, and events" class="flex-1 rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-900">
            <button class="rounded-xl bg-primary-500 px-5 text-sm font-bold text-white">Search</button>
        </form>
        @if($query !== '')
            <div class="mt-6 space-y-6">
                <section>
                    <h2 class="font-bold">People</h2>
                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                        @forelse($users as $user)
                            <div class="flex items-center justify-between gap-3 rounded-xl bg-white p-3 shadow-sm dark:bg-slate-900">
                                <a href="{{ route('profile.show',$user) }}" class="flex min-w-0 items-center gap-3 text-sm">
                                    <x-avatar :user="$user" size="md" />
                                    <span class="min-w-0">
                                        <span class="block truncate font-semibold">{{ $user->name }}</span>
                                        @if($user->grade || $user->section)
                                            <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ collect([$user->grade, $user->section])->filter()->join(' · ') }}</span>
                                        @endif
                                    </span>
                                </a>
                                <x-friend-button :user="$user" :status="$friendStatuses[$user->id]['status'] ?? null" :friendship="$friendStatuses[$user->id]['friendship'] ?? null" class="shrink-0" />
                            </div>
                        @empty
                            <p class="text-sm text-slate-500 sm:col-span-2 dark:text-slate-400">No people match "{{ $query }}". Some students keep their profile private, so they only show up for their friends.</p>
                        @endforelse
                    </div>
                </section>
                <section><h2 class="font-bold">Groups</h2><div class="mt-3 grid gap-2 sm:grid-cols-2">@foreach($groups as $group)<div class="rounded-xl bg-white p-4 text-sm font-semibold shadow-sm dark:bg-slate-900">{{ $group->name }}</div>@endforeach</div></section>
                <section><h2 class="font-bold">Posts</h2><div class="mt-3 space-y-2">@foreach($posts as $post)<div class="rounded-xl bg-white p-4 text-sm shadow-sm dark:bg-slate-900">{{ Str::limit($post->body, 180) }}</div>@endforeach</div></section>
                <section><h2 class="font-bold">Events</h2><div class="mt-3 grid gap-2 sm:grid-cols-2">@foreach($events as $event)<div class="rounded-xl bg-white p-4 text-sm font-semibold shadow-sm dark:bg-slate-900">{{ $event->title }}</div>@endforeach</div></section>
            </div>
        @endif
    </x-page>
</x-app-layout>
