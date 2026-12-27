<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} · {{ config('app.name') }}</title>
    @include('layouts.partials.favicon')
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-canvas font-sans text-slate-900">
    <main class="mx-auto flex min-h-screen max-w-xl items-center px-6 text-center">
        <div class="w-full rounded-3xl bg-white p-10 shadow-xl">
            <div class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-indigo-50 text-3xl" aria-hidden="true">{{ $icon }}</div>
            <p class="mt-5 text-sm font-bold text-primary-600">{{ $code }}</p>
            <h1 class="mt-2 text-3xl font-bold">{{ $title }}</h1>
            <p class="mt-3 leading-7 text-slate-500">{{ $message }}</p>
            <a href="/" class="mt-7 inline-flex rounded-xl bg-primary-500 px-5 py-3 text-sm font-bold text-white">Return home</a>
        </div>
    </main>
</body>
</html>
