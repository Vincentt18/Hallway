<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        {{-- Unsent drafts are kept in this browser per account, and dropped once saved. --}}
        <meta name="draft-scope" content="{{ auth()->id() }}">
        @if(session('cleared_draft'))<meta name="cleared-draft" content="{{ session('cleared_draft') }}">@endif
        @if(\App\Support\Uploads::requestKb())<meta name="upload-limit-kb" content="{{ \App\Support\Uploads::requestKb() }}">@endif
        @isset($navigation)
            {{-- Starting counts for resources/js/badges.js, which keeps them current. --}}
            <meta name="badge-counts" content="{{ json_encode($navigation['counts']) }}">
        @endisset
        <script nonce="{{ Vite::cspNonce() }}">window.SCHOOLCONNECT_USER_ID = {{ auth()->id() ?? 'null' }};</script>

        <title>{{ collect([$title ?? View::shared('pageTitle'), config('app.name')])->filter()->implode(' · ') }}</title>
        @include('layouts.partials.favicon')

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-canvas text-slate-900 dark:bg-slate-950 dark:text-slate-100">
        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:shadow-lg dark:focus:bg-slate-900">Skip to content</a>
        <div class="min-h-screen">
            @include('layouts.navigation')
            <div class="mx-auto flex max-w-7xl gap-6 px-3 sm:px-6 lg:px-8">
                @include('layouts.partials.sidebar')
                {{-- Bottom padding keeps page endings clear of the phone bottom bar. --}}
                <main id="main" class="min-w-0 flex-1 pb-[calc(6rem+env(safe-area-inset-bottom))] pt-4 lg:pb-10" data-page-enter>
                    {{ $slot }}
                </main>
            </div>
            @include('layouts.partials.mobile-nav')
            @include('layouts.partials.toast')
        </div>
    </body>
</html>
