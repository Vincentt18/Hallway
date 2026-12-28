{{-- Phones and tablets: bottom bar with the three most used places, a post button and a
     "Menu" sheet holding every other section. Hidden on desktop, where the sidebar shows. --}}
@php
    $tab = fn (bool $active) => $active
        ? 'text-primary-600 dark:text-white'
        : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white';
@endphp
<div x-data="mobileMenu" x-on:keydown.escape.window="close" class="lg:hidden">
    <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur dark:border-slate-800 dark:bg-slate-950/95" aria-label="Main navigation">
        <div class="mx-auto grid h-16 max-w-lg grid-cols-5 items-center px-2">
            @foreach(['home', 'groups'] as $key)
                @php($item = $navigation['bar'][$key])
                <a href="{{ $item['url'] }}" @if($item['active']) aria-current="page" @endif class="flex flex-col items-center gap-0.5 text-[11px] font-semibold {{ $tab($item['active']) }}">
                    <x-icon :name="$item['icon']" class="h-6 w-6" />{{ $item['label'] }}
                </a>
            @endforeach

            <a href="{{ route('dashboard') }}#compose" data-compose class="mx-auto grid h-11 w-11 place-items-center rounded-2xl bg-primary-500 text-white shadow-lg shadow-primary-500/30 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 dark:focus:ring-offset-slate-950" aria-label="Create post">
                <x-icon name="plus" class="h-6 w-6" />
            </a>

            @php($item = $navigation['bar']['messages'])
            <a href="{{ $item['url'] }}" @if($item['active']) aria-current="page" @endif class="relative flex flex-col items-center gap-0.5 text-[11px] font-semibold {{ $tab($item['active']) }}">
                <x-icon :name="$item['icon']" class="h-6 w-6" />{{ $item['label'] }}
                <span data-badge="messages" data-badge-max="9" @class(['absolute -top-1 left-1/2 ml-2 min-w-4 rounded-full bg-rose-500 px-1 text-center text-[10px] font-bold leading-4 text-white', 'hidden' => ! $item['badge']])><span data-badge-count>{{ $item['badge'] ? ($item['badge'] > 9 ? '9+' : $item['badge']) : '' }}</span><span class="sr-only" data-badge-sr="unread">{{ $item['badge'] ? ' unread' : '' }}</span></span>
            </a>

            <button type="button" x-on:click="toggle" class="relative flex flex-col items-center gap-0.5 text-[11px] font-semibold {{ $tab($navigation['menuActive']) }}" aria-haspopup="dialog" aria-controls="mobile-menu" x-bind:aria-expanded="open">
                <x-icon name="menu" class="h-6 w-6" />Menu
                @if(auth()->user()->isAdmin())
                    <span data-badge="admin-total" @class(['absolute -top-0.5 left-1/2 ml-2 h-2.5 w-2.5 rounded-full bg-rose-500', 'hidden' => ! $navigation['adminBadge']])><span class="sr-only">Items need review</span></span>
                @endif
            </button>
        </div>
    </nav>

    {{-- Menu sheet --}}
    <div x-show="open" x-cloak class="fixed inset-0 z-50" role="dialog" aria-modal="true" aria-labelledby="mobile-menu-title" id="mobile-menu">
        <div x-show="open" x-transition.opacity x-on:click="close" class="absolute inset-0 bg-slate-950/50"></div>
        <div x-show="open"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full"
             class="absolute inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto rounded-t-3xl bg-white px-4 pb-[calc(1.5rem+env(safe-area-inset-bottom))] pt-3 shadow-2xl dark:bg-slate-900">
            <div class="mx-auto mb-3 h-1.5 w-10 rounded-full bg-slate-200 dark:bg-slate-700" aria-hidden="true"></div>
            <div class="mb-2 flex items-center justify-between">
                <h2 id="mobile-menu-title" class="text-lg font-bold">Menu</h2>
                <button type="button" x-on:click="close" class="grid h-10 w-10 place-items-center rounded-xl text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 dark:text-slate-400" aria-label="Close menu">
                    <x-icon name="close" />
                </button>
            </div>

            <a href="{{ route('profile.show', auth()->user()) }}" class="mb-4 flex items-center gap-3 rounded-2xl bg-slate-50 p-3 dark:bg-slate-800">
                <x-avatar :user="auth()->user()" size="lg" />
                <span class="min-w-0">
                    <span class="block truncate font-semibold">{{ auth()->user()->name }}</span>
                    <span class="block text-xs text-slate-500 dark:text-slate-400">View your profile</span>
                </span>
            </a>

            <div class="space-y-4">
                @foreach($navigation['sections'] as $title => $items)
                    <div>
                        <p class="px-3 pb-1 text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">{{ $title }}</p>
                        <div class="space-y-0.5">
                            @foreach($items as $item)
                                @include('layouts.partials.nav-link')
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div class="border-t border-slate-100 pt-3 dark:border-slate-800">
                    @include('layouts.partials.nav-link', ['item' => ['label' => 'Your year in '.config('app.name'), 'icon' => 'sparkles', 'url' => route('wrap-up'), 'active' => request()->routeIs('wrap-up'), 'badge' => null]])
                    @include('layouts.partials.nav-link', ['item' => ['label' => 'Settings', 'icon' => 'settings', 'url' => route('profile.edit'), 'active' => request()->routeIs('profile.edit'), 'badge' => null]])
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-slate-800">
                            <x-icon name="logout" />Log out
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
