@php
    // Each error page passes code, title, message and icon. Optional: actions, a list of
    // ['label' => ..., 'href' => ...] buttons (the first is the main one); by default a
    // single "Return home".
    $actions = $actions ?? [['label' => 'Return home', 'href' => '/']];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @include('layouts.partials.favicon')
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-canvas font-sans text-slate-900">
    <main class="mx-auto flex min-h-screen max-w-xl items-center px-6 text-center">
        <div class="w-full rounded-3xl bg-white p-10 shadow-xl">
            <div class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-indigo-50 text-3xl" aria-hidden="true">{{ $icon }}</div>
            <p class="mt-5 text-sm font-bold text-primary-600">Error {{ $code }}</p>
            <h1 class="mt-2 text-3xl font-bold">{{ $title }}</h1>
            <p class="mt-3 leading-7 text-slate-600">{{ $message }}</p>
            @isset($hint)<p class="mt-3 text-sm leading-6 text-slate-500">{{ $hint }}</p>@endisset
            @if($actions)
                <div class="mt-7 flex flex-wrap justify-center gap-3">
                    @foreach($actions as $action)
                        <a href="{{ $action['href'] }}" @class([
                            'inline-flex rounded-xl px-5 py-3 text-sm font-bold',
                            'bg-primary-500 text-white' => $loop->first,
                            'border border-slate-200 text-slate-700' => ! $loop->first,
                        ])>{{ $action['label'] }}</a>
                    @endforeach
                </div>
            @endif
        </div>
    </main>
</body>
</html>
