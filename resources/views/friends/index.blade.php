<x-app-layout>
    <x-page title="Friends" description="Requests, the friends you have, and classmates you may know.">
        <x-slot:actions>
            <form method="GET" action="{{ route('search') }}" role="search" data-no-busy class="relative w-full sm:w-72">
                <label for="find-people" class="sr-only">Find people by name</label>
                <span class="pointer-events-none absolute inset-y-0 left-3 grid place-items-center text-slate-400 dark:text-slate-500"><x-icon name="search" class="h-4 w-4" /></span>
                <input id="find-people" name="q" type="search" placeholder="Find people by name" class="w-full rounded-xl border-slate-200 py-2 pl-9 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-900">
            </form>
        </x-slot:actions>
        {{-- Only what has something in it: empty request and friend lists are left out, so the
             people to add come first for someone who is just starting. --}}
        <div class="mt-5 space-y-5">
            @if($incoming->isNotEmpty() || $outgoing->isNotEmpty())
                <section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                    @if($incoming->isNotEmpty())
                        <h2 class="font-bold">Friend requests <span class="font-normal text-slate-500 dark:text-slate-400">({{ $incoming->count() }})</span></h2>
                        <div class="mt-4 grid gap-3 md:grid-cols-2">
                            @foreach($incoming as $friendship)
                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 p-3 dark:bg-slate-800">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <x-avatar :user="$friendship->requester" size="sm" />
                                        <x-user-link :user="$friendship->requester" class="truncate text-sm font-semibold" />
                                    </div>
                                    <x-friend-button :user="$friendship->requester" status="incoming" :friendship="$friendship" />
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($outgoing->isNotEmpty())
                        <h2 @class(['font-bold', 'mt-6' => $incoming->isNotEmpty()])>Sent requests</h2>
                        <div class="mt-3 grid gap-2 md:grid-cols-2">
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
            @endif

            @if($friends->isNotEmpty())
                <section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                    <h2 class="font-bold">Your friends <span class="font-normal text-slate-500 dark:text-slate-400">({{ $friends->count() }})</span></h2>
                    <div class="mt-4 grid gap-2 md:grid-cols-2">
                        @foreach($friends as $friend)
                            <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-100 px-3 py-3 dark:border-slate-800">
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
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                <h2 class="font-bold">People you may know</h2>
                @if($friends->isEmpty())
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">You haven't added any friends yet. Add a few classmates to see their posts on Home and chat with them.</p>
                @endif
                <div class="mt-4 grid gap-2 md:grid-cols-2">
                    @forelse($suggestions as $person)
                        <article class="flex items-center gap-3 rounded-xl border border-slate-100 p-3 dark:border-slate-800">
                            <x-avatar :user="$person" />
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('profile.show', $person) }}" class="block truncate text-sm font-semibold hover:underline">{{ $person->name }}</a>
                                <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $person->suggestion_reason }}</p>
                            </div>
                            <x-friend-button :user="$person" status="none" class="shrink-0" />
                        </article>
                    @empty
                        <p class="text-sm text-slate-500 md:col-span-2 dark:text-slate-400">No suggestions right now. Add your grade and section in <a href="{{ route('profile.edit') }}" class="font-semibold text-primary-700 hover:underline dark:text-primary-300">Settings</a> to see classmates here, or find people by name with the search box above.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </x-page>
</x-app-layout>
