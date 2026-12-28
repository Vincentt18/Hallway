{{-- Top bar: logo, search and account. Sections live in the sidebar (desktop) and the
     bottom bar (phones), so they are not repeated here. --}}
<header x-data="navigation" class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 backdrop-blur dark:border-slate-800 dark:bg-slate-950/95">
    <div class="mx-auto flex h-16 max-w-7xl items-center gap-3 px-4 sm:px-6 lg:px-8">
        <a href="{{ route('dashboard') }}" class="shrink-0 text-slate-900 lg:w-56 dark:text-white" aria-label="{{ config('app.name') }} home">
            <x-brand />
        </a>

        <form action="{{ route('search') }}" method="GET" role="search" class="hidden flex-1 md:block">
            <label class="relative block max-w-md">
                <span class="pointer-events-none absolute inset-y-0 left-3 grid place-items-center text-slate-500 dark:text-slate-400"><x-icon name="search" class="h-4 w-4" /></span>
                <input type="search" name="q" aria-label="Search" value="{{ request('q') }}" placeholder="Search people, posts, groups, lost items and more" class="h-10 w-full rounded-xl border-slate-200 bg-slate-50 pl-9 pr-3 text-sm dark:border-slate-700 dark:bg-slate-900">
            </label>
        </form>

        <div class="ml-auto flex items-center gap-1 sm:gap-2">
            <a href="{{ route('search') }}" class="grid h-10 w-10 place-items-center rounded-xl text-slate-500 hover:bg-slate-100 md:hidden dark:hover:bg-slate-800 dark:text-slate-400" aria-label="Search">
                <x-icon name="search" />
            </a>
            <button type="button" data-dark-toggle class="grid h-10 w-10 place-items-center rounded-xl text-slate-500 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-primary-500 dark:hover:bg-slate-800 dark:text-slate-400" aria-label="Toggle dark mode">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>
            </button>
            <a href="{{ route('notifications.index') }}" data-notification-bell @if(request()->routeIs('notifications.*')) aria-current="page" @endif class="relative grid h-10 w-10 place-items-center rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 {{ request()->routeIs('notifications.*') ? 'text-primary-600 dark:text-white' : 'text-slate-500' }}" aria-label="Notifications">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
                <span data-badge="notifications" @class(['absolute right-2 top-2 h-2 w-2 rounded-full bg-rose-500', 'hidden' => ! $navigation['counts']['notifications']])><span class="sr-only">Unread notifications</span></span>
            </a>
            <div class="relative">
                <button type="button" @click="toggleProfile" class="rounded-full focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 dark:focus:ring-offset-slate-950" aria-label="Open account menu" aria-haspopup="menu" x-bind:aria-expanded="profileOpen"><x-avatar :user="Auth::user()" /></button>
                <div x-show="profileOpen" @click.outside="closeProfile" x-cloak class="absolute right-0 mt-2 w-56 rounded-xl border border-slate-200 bg-white p-2 shadow-xl dark:border-slate-700 dark:bg-slate-900">
                    <div class="border-b border-slate-100 px-3 pb-2 pt-1 dark:border-slate-800">
                        <p class="truncate text-sm font-semibold">{{ Auth::user()->name }}</p>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ ucfirst(Auth::user()->role) }}</p>
                    </div>
                    <a href="{{ route('profile.show', Auth::user()) }}" class="mt-1 flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-slate-50 dark:hover:bg-slate-800"><x-icon name="user" class="h-4 w-4" />My profile</a>
                    <a href="{{ route('wrap-up') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-slate-50 dark:hover:bg-slate-800"><x-icon name="sparkles" class="h-4 w-4" />Your year in {{ config('app.name') }}</a>
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-slate-50 dark:hover:bg-slate-800"><x-icon name="settings" class="h-4 w-4" />Settings</a>
                    @if(Auth::user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-slate-50 dark:hover:bg-slate-800"><x-icon name="dashboard" class="h-4 w-4" />Admin panel</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-slate-800"><x-icon name="logout" class="h-4 w-4" />Log out</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
