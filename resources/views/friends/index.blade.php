<x-app-layout>
    <div class="mx-auto max-w-5xl">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold">Friends</h1>
            <form method="GET" action="{{ route('search') }}" role="search" class="relative w-full sm:w-72">
                <label for="find-people" class="sr-only">Find people by name</label>
                <span class="pointer-events-none absolute inset-y-0 left-3 grid place-items-center text-slate-400 dark:text-slate-500"><x-icon name="search" class="h-4 w-4" /></span>
                <input id="find-people" name="q" type="search" placeholder="Find people by name" class="w-full rounded-xl border-slate-200 py-2 pl-9 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-900">
            </form>
        </div>
        <div class="mt-5 grid gap-5 md:grid-cols-2">
            <section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                <h2 class="font-bold">Friend requests</h2>
                <div class="mt-4 space-y-3">
                    @forelse($incoming as $friendship)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 p-3 dark:bg-slate-800">
                            <div class="flex min-w-0 items-center gap-3">
                                <x-avatar :user="$friendship->requester" size="sm" />
                                <x-user-link :user="$friendship->requester" class="truncate text-sm font-semibold" />
                            </div>
                            <x-friend-button :user="$friendship->requester" status="incoming" :friendship="$friendship" />
                        </div>
                    @empty
                        <p class="text-sm text-slate-500 dark:text-slate-400">No new requests.</p>
                    @endforelse
                </div>

                @if($outgoing->isNotEmpty())
                    <h2 class="mt-6 font-bold">Sent requests</h2>
                    <div class="mt-3 space-y-2">
                        @foreach($outgoing as $friendship)
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-100 p-3 dark:border-slate-800">
                                <div class="flex min-w-0 items-center gap-3">
                                    <x-avatar :user="$friendship->addressee" size="sm" />
                                    <x-user-link :user="$friendship->addressee" class="truncate text-sm font-semibold" />
                                </div>
                                <x-friend-button :user="$friendship->addressee" status="requested" />
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
            <section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                <h2 class="font-bold">Your friends @if($friends->isNotEmpty())<span class="font-normal text-slate-500 dark:text-slate-400">({{ $friends->count() }})</span>@endif</h2>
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
                        <p class="text-sm text-slate-500 dark:text-slate-400">No friends yet. Add people from "People you may know" below, or find a classmate by name with the search box above.</p>
                    @endforelse
                </div>
            </section>
        </div>
        <section class="mt-5 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
            <h2 class="font-bold">People you may know</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @forelse($suggestions as $person)
                    <article class="flex flex-col items-center rounded-xl border border-slate-100 p-4 text-center dark:border-slate-800">
                        <x-avatar :user="$person" size="lg" />
                        <a href="{{ route('profile.show', $person) }}" class="mt-3 block text-sm font-semibold hover:underline">{{ $person->name }}</a>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $person->suggestion_reason }}</p>
                        <x-friend-button :user="$person" status="none" full class="mt-3" />
                    </article>
                @empty
                    <p class="text-sm text-slate-500 sm:col-span-2 lg:col-span-3 dark:text-slate-400">No suggestions right now. Add your grade and section in Settings to see classmates here, or find people by name with the search box above.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-app-layout>
