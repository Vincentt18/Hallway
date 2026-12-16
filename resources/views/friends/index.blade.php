<x-app-layout>
    <div class="mx-auto max-w-5xl">
        <h1 class="text-2xl font-bold">Friends</h1>
        <div class="mt-5 grid gap-5 md:grid-cols-2">
            <section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                <h2 class="font-bold">Friend requests</h2>
                <div class="mt-4 space-y-3">
                    @forelse($incoming as $friendship)
                        <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 p-3 dark:bg-slate-800">
                            <a href="{{ route('profile.show', $friendship->requester) }}" class="font-semibold text-sm">{{ $friendship->requester->name }}</a>
                            <div class="flex gap-2">
                                <button type="button" data-friend-response="{{ $friendship->id }}" data-status="accepted" class="rounded-lg bg-primary-500 px-3 py-2 text-xs font-bold text-white">Accept</button>
                                <button type="button" data-friend-response="{{ $friendship->id }}" data-status="declined" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold dark:border-slate-700">Decline</button>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No new requests.</p>
                    @endforelse
                </div>
            </section>
            <section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                <h2 class="font-bold">Your friends</h2>
                <div class="mt-4 space-y-2">
                    @forelse($friends as $friend)
                        <div class="flex items-center justify-between rounded-xl border border-slate-100 px-3 py-3 dark:border-slate-800">
                            <a href="{{ route('profile.show', $friend) }}" class="text-sm font-semibold">{{ $friend->name }}</a>
                            <button type="button" data-remove-friend="{{ $friend->id }}" class="text-xs text-rose-500">Remove</button>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">No friends added yet.</p>
                    @endforelse
                </div>
            </section>
        </div>
        <section class="mt-5 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
            <h2 class="font-bold">People you may know</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($suggestions as $person)
                    <article class="rounded-xl border border-slate-100 p-4 text-center dark:border-slate-800">
                        <span class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-primary-100 font-bold text-primary-700">{{ strtoupper(substr($person->name, 0, 1)) }}</span>
                        <a href="{{ route('profile.show', $person) }}" class="mt-3 block font-semibold text-sm">{{ $person->name }}</a>
                        <p class="mt-1 text-xs text-slate-400">{{ $person->grade }} · {{ $person->section }}</p>
                        <button type="button" data-send-friend="{{ $person->id }}" class="mt-3 w-full rounded-lg bg-primary-500 px-3 py-2 text-xs font-bold text-white">Add friend</button>
                    </article>
                @endforeach
            </div>
        </section>
    </div>
</x-app-layout>
