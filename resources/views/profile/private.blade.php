{{-- Shown instead of a profile the viewer isn't allowed to open. Only the name and photo,
     which already appear next to this person's posts, are shown. --}}
<x-app-layout :title="$user->name">
    <x-page width="narrow" :back="route('dashboard')" back-history>
        <section class="rounded-2xl bg-white p-8 text-center shadow-sm dark:bg-slate-900">
            <div class="relative mx-auto w-fit">
                <x-avatar :user="$user" size="xl" />
                <span class="absolute -bottom-1 -right-1 grid h-8 w-8 place-items-center rounded-full bg-slate-700 text-white ring-4 ring-white dark:bg-slate-600 dark:ring-slate-900" aria-hidden="true">
                    <x-icon name="lock" class="h-4 w-4" />
                </span>
            </div>
            <h1 class="mt-4 text-xl font-bold">{{ $user->name }}</h1>
            <p class="mt-1 text-sm font-semibold text-slate-600 dark:text-slate-300">This profile is private</p>

            @php($status = auth()->user()->friendStatusWith($user))
            <p class="mx-auto mt-3 max-w-sm text-sm text-slate-500 dark:text-slate-400">
                @if($user->profile_privacy === 'only_me')
                    {{ $user->name }} keeps their profile to themselves.
                @elseif($status === 'requested')
                    Your friend request has been sent. You'll see their profile once they accept.
                @elseif($status === 'incoming')
                    {{ $user->name }} sent you a friend request. Accept it to see their profile.
                @else
                    Only {{ $user->name }}'s friends can see their profile. Send a friend request, and you'll see it once they accept.
                @endif
            </p>

            <div class="mt-5 flex flex-wrap items-center justify-center gap-2">
                <x-friend-button :user="$user" />
                @if($user->canBeMessagedBy(auth()->user()))
                    <x-message-button :user="$user" class="border border-slate-200 hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800" />
                @endif
            </div>

            <div class="mt-6 flex flex-wrap items-center justify-center gap-4 text-sm">
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('dashboard') }}" class="font-semibold text-primary-700 hover:underline dark:text-primary-300">Go back</a>
                <button type="button" data-report="user" data-report-id="{{ $user->id }}" class="font-semibold text-slate-500 hover:underline dark:text-slate-400">Report user</button>
                <x-block-button :user="$user" class="font-semibold text-slate-500 hover:underline dark:text-slate-400" />
            </div>
        </section>
    </x-page>
</x-app-layout>
