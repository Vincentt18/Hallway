<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <script>window.SCHOOLCONNECT_USER_ID = {{ auth()->id() ?? 'null' }};</script>

        <title>{{ config('app.name', 'SchoolConnect') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-canvas text-slate-900 dark:bg-slate-950 dark:text-slate-100">
        <div class="min-h-screen">
            @include('layouts.navigation')
            <main class="mx-auto max-w-7xl px-3 pb-24 pt-4 sm:px-6 lg:px-8 lg:pb-8" data-page-enter>
                {{ $slot }}
            </main>
            <nav class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t border-slate-200 bg-white/95 px-2 py-2 backdrop-blur md:hidden dark:border-slate-800 dark:bg-slate-950/95" aria-label="Mobile navigation">
                <a href="{{ route('dashboard') }}" class="flex flex-col items-center gap-1 text-xs font-semibold text-primary-600"><span class="text-lg">⌂</span>Home</a>
                <a href="{{ route('groups.index') }}" class="flex flex-col items-center gap-1 text-xs text-slate-500"><span class="text-lg">◫</span>Groups</a>
                <button type="button" onclick="document.querySelector('[data-post-form]')?.scrollIntoView({behavior:'smooth'})" class="-mt-7 mx-auto grid h-14 w-14 place-items-center rounded-full bg-primary-500 text-3xl text-white shadow-xl" aria-label="Create post">+</button>
                <a href="{{ route('messages.index') }}" class="flex flex-col items-center gap-1 text-xs text-slate-500"><span class="text-lg">◌</span>Messages</a>
                <a href="{{ route('profile.edit') }}" class="flex flex-col items-center gap-1 text-xs text-slate-500"><span class="text-lg">♙</span>Profile</a>
            </nav>
        </div>
    </body>
</html>
