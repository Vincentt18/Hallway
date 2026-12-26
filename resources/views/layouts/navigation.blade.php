<nav x-data="{ open: false, profileOpen: false }" class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/95 backdrop-blur dark:border-slate-800 dark:bg-slate-950/95">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-bold text-slate-900 dark:text-white">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-primary-500 text-sm text-white">S</span>
            <span class="hidden sm:inline">SchoolConnect</span>
        </a>
        <div class="hidden md:flex items-center gap-1 rounded-xl bg-slate-100 p-1 dark:bg-slate-900">
            <a href="{{ route('dashboard') }}" class="rounded-lg px-4 py-2 text-sm font-semibold {{ request()->routeIs('dashboard') ? 'bg-white text-primary-600 shadow-sm dark:bg-slate-800' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400' }}">Home</a>
            <a href="{{ route('profile.edit') }}" class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-500 hover:text-slate-900 dark:text-slate-400">Profile</a>
            <a href="{{ route('friends.index') }}" class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-500 hover:text-slate-900 dark:text-slate-400">Friends</a>
            <a href="{{ route('messages.index') }}" class="rounded-lg px-4 py-2 text-sm font-semibold text-slate-500 hover:text-slate-900 dark:text-slate-400">Messages</a>
        </div>
        <form action="{{ route('search') }}" method="GET" class="hidden lg:block">
            <input type="search" name="q" aria-label="Search" value="{{ request('q') }}" placeholder="Search" class="h-10 w-44 rounded-xl border-slate-200 bg-slate-50 px-3 text-sm dark:border-slate-700 dark:bg-slate-900">
        </form>
        <div class="flex items-center gap-2">
            <button type="button" data-dark-toggle class="grid h-10 w-10 place-items-center rounded-xl text-slate-500 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-primary-500 dark:hover:bg-slate-800" aria-label="Toggle dark mode">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>
            </button>
            <a href="{{ route('notifications.index') }}" data-notification-bell class="relative grid h-10 w-10 place-items-center rounded-xl text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="Notifications">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
                @if(auth()->user()->unreadNotifications()->exists())
                    <span class="absolute right-2 top-2 h-2 w-2 rounded-full bg-rose-500"></span>
                @endif
            </a>
            <div class="relative">
                <button @click="profileOpen = !profileOpen" class="grid h-10 w-10 place-items-center rounded-full bg-primary-100 text-sm font-bold text-primary-700" aria-label="Open profile menu">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</button>
                <div x-show="profileOpen" @click.outside="profileOpen = false" x-cloak class="absolute right-0 mt-2 w-48 rounded-xl border border-slate-200 bg-white p-2 shadow-xl dark:border-slate-700 dark:bg-slate-900">
                    <a href="{{ route('profile.edit') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-slate-50 dark:hover:bg-slate-800">Profile settings</a>
                    @if(Auth::user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-slate-50 dark:hover:bg-slate-800">Admin panel</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="block w-full rounded-lg px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 dark:hover:bg-slate-800">Log out</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</nav>
