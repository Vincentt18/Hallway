<x-app-layout>
    <x-page title="Search" description="Find people, groups, posts, events, Lost & Found items and polls.">
        <form action="{{ route('search') }}" method="GET" class="mt-5 flex gap-2">
            <input type="search" name="q" value="{{ $query }}" aria-label="Search" placeholder="Search people, groups, posts, events, lost items and polls" class="flex-1 rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-900">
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
                @php($card = 'block rounded-xl bg-white p-4 text-sm shadow-sm hover:ring-2 hover:ring-primary-500/40 dark:bg-slate-900')
                @php($none = 'text-sm text-slate-500 dark:text-slate-400')
                <section>
                    <h2 class="font-bold">Groups</h2>
                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                        @forelse($groups as $group)
                            <a href="{{ route('groups.show', $group) }}" class="{{ $card }} font-semibold">{{ $group->name }}</a>
                        @empty
                            <p class="{{ $none }} sm:col-span-2">No groups match.</p>
                        @endforelse
                    </div>
                </section>
                <section>
                    <h2 class="font-bold">Posts</h2>
                    <div class="mt-3 space-y-2">
                        @forelse($posts as $post)
                            <a href="{{ route('posts.show', $post) }}" class="{{ $card }}">
                                <span class="block text-xs text-slate-500 dark:text-slate-400">{{ $post->author->name }} · {{ $post->created_at->diffForHumans() }}</span>
                                <span class="mt-1 block">{{ Str::limit($post->body, 180) }}</span>
                            </a>
                        @empty
                            <p class="{{ $none }}">No posts match.</p>
                        @endforelse
                    </div>
                </section>
                <section>
                    <h2 class="font-bold">Events</h2>
                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                        @forelse($events as $event)
                            <a href="{{ route('events.show', $event) }}" class="{{ $card }}">
                                <span class="block font-semibold">{{ $event->title }}</span>
                                <span class="mt-1 block text-xs text-slate-500 dark:text-slate-400">{{ $event->starts_at->format('D, M j · g:i A') }}@if($event->location) · {{ $event->location }}@endif</span>
                            </a>
                        @empty
                            <p class="{{ $none }} sm:col-span-2">No events match.</p>
                        @endforelse
                    </div>
                </section>
                <section>
                    <div class="flex items-baseline justify-between gap-3">
                        <h2 class="font-bold">Lost &amp; Found</h2>
                        @if($lostFound->isNotEmpty())<a href="{{ route('lost-found.index', ['q' => $query]) }}" class="text-sm font-semibold text-primary-700 hover:underline dark:text-primary-300">See all</a>@endif
                    </div>
                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                        @forelse($lostFound as $item)
                            <a href="{{ route('lost-found.index', ['status' => $item->status, 'q' => $query]) }}#item-{{ $item->id }}" class="{{ $card }}">
                                <span class="flex items-center justify-between gap-2">
                                    <span class="truncate font-semibold">{{ $item->title }}</span>
                                    <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ $item->isClaimed() ? 'Claimed' : ucfirst($item->status) }}</span>
                                </span>
                                <span class="mt-1 block truncate text-xs text-slate-500 dark:text-slate-400">{{ $item->location ?: Str::limit($item->description, 80) }}</span>
                            </a>
                        @empty
                            <p class="{{ $none }} sm:col-span-2">No Lost &amp; Found items match.</p>
                        @endforelse
                    </div>
                </section>
                <section>
                    <div class="flex items-baseline justify-between gap-3">
                        <h2 class="font-bold">Polls</h2>
                        @if($polls->isNotEmpty())<a href="{{ route('polls.index', ['q' => $query]) }}" class="text-sm font-semibold text-primary-700 hover:underline dark:text-primary-300">See all</a>@endif
                    </div>
                    <div class="mt-3 space-y-2">
                        @forelse($polls as $poll)
                            <a href="{{ route('polls.index', ['q' => $query]) }}#poll-{{ $poll->id }}" class="{{ $card }}">
                                <span class="block font-semibold">{{ $poll->question }}</span>
                                <span class="mt-1 block text-xs text-slate-500 dark:text-slate-400">{{ $poll->isClosed() ? 'Closed' : 'Open' }} · asked {{ $poll->created_at->diffForHumans() }}</span>
                            </a>
                        @empty
                            <p class="{{ $none }}">No polls match.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        @endif
    </x-page>
</x-app-layout>
