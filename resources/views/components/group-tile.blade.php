{{-- A group's colour tile with its initials: the same colour everywhere the group appears. --}}
@props(['group', 'size' => 'md'])
@php
    // Dark enough shades that white initials keep at least 4.5:1 contrast.
    $palette = [
        'from-indigo-600 to-violet-700',
        'from-teal-700 to-emerald-700',
        'from-rose-600 to-rose-700',
        'from-sky-700 to-indigo-700',
        'from-amber-700 to-orange-700',
        'from-fuchsia-700 to-purple-700',
    ];
    $colour = $palette[$group->id % count($palette)];
    $initials = collect(preg_split('/\s+/', trim($group->name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->join('');
    $sizes = ['sm' => 'h-9 w-9 rounded-lg text-xs', 'md' => 'h-11 w-11 rounded-xl text-sm', 'lg' => 'h-14 w-14 rounded-2xl text-lg'];
@endphp
<span aria-hidden="true" {{ $attributes->class(['grid shrink-0 select-none place-items-center bg-gradient-to-br font-bold text-white', $colour, $sizes[$size] ?? $sizes['md']]) }}>{{ $initials }}</span>
