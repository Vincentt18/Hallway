<x-app-layout>
    <div class="mx-auto max-w-5xl">
        <h1 class="text-2xl font-bold">Friends</h1>
        <div class="mt-5 grid gap-5 md:grid-cols-2">
            <section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                <h2 class="font-bold">Friend requests</h2>
                <div class="mt-4 space-y-3">
                    @forelse($incoming as $friendship)
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 p-3 dark:bg-slate-800">
                            <div class="flex min-w-0 items-center gap-3">
                                <x-avatar :user="$friendship->requester" size="sm" />
                                <x-user-link :user="$friendship->requester" class="truncate text-sm font-semibold" />
                            </div>
                            <div class="flex gap-2">
                                <button type="button" data-friend-response="{{ $friendship->id }}" data-status="accepted" class="rounded-lg bg-primary-500 px-3 py-2 text-xs font-bold text-white">Accept</button>
                                <button type="button" data-friend-response="{{ $friendship->id }}" data-status="declined" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold dark:border-slate-700">Decline</button>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500 dark:text-slate-400">No new requests.</p>
                    @endforelse
                </div>
            </section>
            <section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                <h2 class="font-bold">Your friends</h2>
                <div class="mt-4 space-y-2">
                    @forelse($friends as $friend)
                        <div class="flex items-center justify-between rounded-xl border border-slate-100 px-3 py-3 dark:border-slate-800">
                            <a href="{{ route('profile.show', $friend) }}" class="flex min-w-0 items-center gap-3 text-sm font-semibold">
                                <x-avatar :user="$friend" size="sm" />
                                <span class="truncate">{{ $friend->name }}</span>
                            </a>
                            <div class="flex shrink-0 items-center gap-1">
                                @if($friend->message_privacy !== 'none')
                                    <x-message-button :user="$friend" class="text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-primary-500/20" />
                                @endif
                                <button type="button" data-remove-friend="{{ $friend->id }}" class="rounded-lg px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-slate-800">Remove</button>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500 dark:text-slate-400">No friends yet. Add people from "People you may know" below, or search for a classmate.</p>
                    @endforelse
                </div>
            </section>
        </div>
        <section class="mt-5 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
            <h2 class="font-bold">People you may know</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @forelse($suggestions as $person)
                    <article class="rounded-xl border border-slate-100 p-4 text-center dark:border-slate-800">
                        <x-avatar :user="$person" size="lg" class="mx-auto" />
                        <a href="{{ route('profile.show', $person) }}" class="mt-3 block font-semibold text-sm">{{ $person->name }}</a>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $person->grade }} · {{ $person->section }}</p>
                        <button type="button" data-send-friend="{{ $person->id }}" class="mt-3 w-full rounded-lg bg-primary-500 px-3 py-2 text-xs font-bold text-white">Add friend</button>
                    </article>
                @empty
                    <p class="text-sm text-slate-500 sm:col-span-2 lg:col-span-3 dark:text-slate-400">No suggestions right now. Use search to find classmates by name.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-app-layout>
