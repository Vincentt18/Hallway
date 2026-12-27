@props(['user', 'size' => 'md'])
@php
    $sizes = [
        'xs' => 'h-7 w-7 text-[11px]',
        'sm' => 'h-9 w-9 text-xs',
        'md' => 'h-10 w-10 text-sm',
        'lg' => 'h-12 w-12 text-base',
        'xl' => 'h-20 w-20 text-2xl',
    ];
    // White initials on these backgrounds all reach at least 4.5:1 contrast. The colour is
    // fixed per person, so the same student always has the same colour.
    $colours = ['bg-indigo-600', 'bg-sky-700', 'bg-teal-700', 'bg-emerald-700', 'bg-amber-700', 'bg-rose-600', 'bg-fuchsia-700', 'bg-violet-600'];
    $deleted = $user->isDeletedPlaceholder();
    $colour = $deleted ? 'bg-slate-400 dark:bg-slate-600' : $colours[crc32((string) $user->id) % count($colours)];
    $sizeClasses = $sizes[$size] ?? $sizes['md'];
@endphp
{{-- Decorative: the person's name is always shown next to it. --}}
@if(! $deleted && $user->avatar)
    <img src="{{ \App\Support\Media::url($user->avatar) }}" alt="" {{ $attributes->merge(['class' => "{$sizeClasses} shrink-0 rounded-full object-cover"]) }}>
@else
    <span aria-hidden="true" {{ $attributes->merge(['class' => "{$sizeClasses} {$colour} grid shrink-0 select-none place-items-center rounded-full font-bold text-white"]) }}>{{ $deleted ? '?' : $user->initials() }}</span>
@endif
