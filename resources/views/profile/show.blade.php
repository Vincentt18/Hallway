<x-app-layout>
    <x-page width="narrow" :back="route('dashboard')" back-history>
        <section class="overflow-hidden rounded-2xl bg-white shadow-sm dark:bg-slate-900">
            @if($user->cover)<img src="{{ Storage::url($user->cover) }}" alt="{{ $user->name }} cover photo" class="h-48 w-full object-cover">@else<div class="h-48 bg-gradient-to-r from-indigo-100 to-teal-100 dark:from-indigo-950 dark:to-teal-950"></div>@endif
            <div class="-mt-10 px-6 pb-6">
                <x-avatar :user="$user" size="xl" class="border-4 border-white dark:border-slate-900" />
                <h1 class="mt-3 text-2xl font-bold">{{ $user->name }}</h1>
                @if(auth()->id() !== $user->id)
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <x-friend-button :user="$user" />
                        @if($user->canBeMessagedBy(auth()->user()))
                            <x-message-button :user="$user" class="bg-primary-500 text-white hover:bg-primary-600" />
                        @endif
                        <button type="button" data-report="user" data-report-id="{{ $user->id }}" class="rounded-lg px-3 py-2 text-xs font-semibold text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800">Report user</button>
                    </div>
                @endif
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $user->grade }} · {{ $user->section }}</p>
                @if($user->bio)<p class="mt-3 text-sm text-slate-600 dark:text-slate-300">{{ $user->bio }}</p>@endif
            </div>
        </section>
        <div class="mt-5 space-y-4">
            @forelse($posts as $post)<x-post-card :post="$post" />@empty
                <div class="rounded-2xl bg-white p-8 text-center text-sm text-slate-500 dark:bg-slate-900 dark:text-slate-400">No posts yet. Be the first to share!</div>
            @endforelse
        </div>
    </x-page>
</x-app-layout>
