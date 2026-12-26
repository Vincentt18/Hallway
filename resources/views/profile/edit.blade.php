<x-app-layout>
    <div class="mx-auto max-w-4xl">
        <h1 class="text-2xl font-bold">Settings</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Change how you appear, who can reach you and how you sign in.</p>

        <div class="mt-5 lg:grid lg:grid-cols-[180px_minmax(0,1fr)] lg:gap-6">
            {{-- Jump links: a row of chips on phones, a sticky list on wide screens. --}}
            <nav aria-label="Settings sections" class="-mx-3 mb-5 overflow-x-auto px-3 pb-1 sm:mx-0 sm:px-0 lg:mb-0 lg:sticky lg:top-24 lg:self-start lg:overflow-visible lg:px-0">
                <ul class="flex gap-2 lg:flex-col lg:gap-1">
                    @foreach(['profile' => ['Profile', 'user'], 'privacy' => ['Privacy', 'eye'], 'password' => ['Password', 'lock'], 'delete-account' => ['Delete account', 'trash']] as $anchor => [$label, $icon])
                        <li>
                            <a href="#{{ $anchor }}" class="flex items-center gap-2 whitespace-nowrap rounded-full bg-white px-3 py-1.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-100 lg:rounded-lg lg:bg-transparent lg:shadow-none dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 lg:dark:bg-transparent">
                                <x-icon :name="$icon" class="h-4 w-4 text-slate-500 dark:text-slate-400" />{{ $label }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="space-y-6">
                @include('profile.partials.update-profile-information-form')
                @include('profile.partials.update-privacy-form')
                @include('profile.partials.update-password-form')
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
