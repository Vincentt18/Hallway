<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    @include('layouts.partials.favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans text-slate-900 antialiased">
    <header class="relative overflow-hidden bg-white">
        <nav class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-6 py-5">
            <a href="/" class="flex min-w-0 text-xl">
                <x-brand size="lg" />
            </a>
            {{-- On phones only "Log in" fits beside the logo; "Create your account" is right below. --}}
            <div class="flex shrink-0 items-center gap-3">
                <a href="{{ route('login') }}" class="whitespace-nowrap rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:text-primary-600 sm:border-transparent">Log in</a>
                <a href="{{ route('register') }}" class="hidden whitespace-nowrap rounded-xl bg-primary-500 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-indigo-100 sm:inline-block">Join your school</a>
            </div>
        </nav>
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-6 pb-20 pt-12 lg:grid-cols-2 lg:pb-28">
            <div data-page-enter>
                <span class="rounded-full bg-indigo-50 px-3 py-1 text-sm font-semibold text-primary-600">Built exclusively for schools</span>
                <h1 class="mt-6 max-w-xl text-5xl font-extrabold leading-[1.05] tracking-tight text-slate-950 sm:text-6xl">One school.<br><span class="text-primary-500">One connected community.</span></h1>
                <p class="mt-6 max-w-lg text-lg leading-8 text-slate-600">Share updates, join clubs, organize events, and stay close to your class in a safe school-only social space.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="rounded-xl bg-primary-500 px-6 py-3.5 font-semibold text-white shadow-xl shadow-indigo-200">Create your account</a>
                    <a href="#features" class="rounded-xl border border-slate-200 px-6 py-3.5 font-semibold text-slate-700 hover:bg-slate-50">Explore features</a>
                </div>
            </div>
            <div class="relative" data-page-enter>
                <div class="absolute -left-8 top-16 h-24 w-24 rounded-full bg-amber-200/70 blur-xl"></div>
                <div class="relative rounded-3xl border border-slate-100 bg-canvas p-5 shadow-2xl shadow-slate-200">
                    <div class="rounded-2xl bg-white p-5">
                        <div class="flex items-center gap-3">
                            <span class="h-11 w-11 rounded-full bg-indigo-100"></span>
                            <div><div class="h-3 w-32 rounded bg-slate-200"></div><div class="mt-2 h-2 w-20 rounded bg-slate-100"></div></div>
                        </div>
                        <div class="mt-5 h-32 rounded-2xl bg-gradient-to-br from-indigo-100 to-teal-100"></div>
                        <div class="mt-4 flex gap-4 text-sm text-slate-400"><span>♡ 124</span><span>◯ 18</span></div>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <section id="features" class="bg-canvas px-6 py-20">
        <div class="mx-auto max-w-7xl">
            <h2 class="text-center text-3xl font-bold">Everything your school community needs</h2>
            <div class="mt-10 grid gap-5 md:grid-cols-3">
                @foreach ([['Feeds', 'Share moments and class updates with your school.'], ['Groups', 'Stay organized with clubs, classes, and private communities.'], ['Events', 'Discover events and let everyone know when you are attending.']] as $feature)
                    <article data-scroll-reveal class="rounded-2xl bg-white p-7 shadow-sm">
                        <div class="h-11 w-11 rounded-xl bg-indigo-50"></div>
                        <h3 class="mt-5 font-bold text-lg">{{ $feature[0] }}</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">{{ $feature[1] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
    <footer class="border-t border-slate-100 bg-white px-6 py-8 text-center text-sm text-slate-500">
        © {{ date('Y') }} {{ config('app.name') }}. Built for safe school communities.
    </footer>
</body>
</html>
