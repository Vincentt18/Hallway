<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ collect([$title ?? null, config('app.name')])->filter()->implode(' · ') }}</title>
        @include('layouts.partials.favicon')

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-white">
        <div class="min-h-screen flex flex-col items-center justify-center px-4 py-10 bg-[radial-gradient(circle_at_top_left,#EEF2FF,transparent_38%),#F5F7FB] dark:bg-slate-950">
            <a href="/" class="mb-6 text-xl text-slate-900 dark:text-white">
                <x-brand size="lg" />
            </a>
            <div class="w-full sm:max-w-md rounded-2xl border border-white/80 bg-white p-6 shadow-xl shadow-slate-200/60 dark:border-slate-800 dark:bg-slate-900 sm:p-8">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
