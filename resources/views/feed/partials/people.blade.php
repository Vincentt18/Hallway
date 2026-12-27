@if($people->isNotEmpty())
    <section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
        <div class="flex items-center justify-between">
            <h2 class="font-bold">People you may know</h2>
            <a href="{{ route('friends.index') }}" class="text-xs font-semibold text-primary-700 hover:underline dark:text-primary-300">More</a>
        </div>
        <div class="mt-3 space-y-3">
            @foreach($people as $person)
                {{-- The button sits beside the name, not under it, so the box stays about as short
                     as the others in the phone's "Around school" row. --}}
                <div class="flex items-center gap-3">
                    <x-avatar :user="$person" size="sm" />
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('profile.show', $person) }}" class="block truncate text-sm font-semibold hover:underline">{{ $person->name }}</a>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $person->suggestion_reason }}</p>
                    </div>
                    <x-friend-button :user="$person" status="none" compact class="max-w-[50%] shrink-0 justify-end" />
                </div>
            @endforeach
        </div>
    </section>
@endif
