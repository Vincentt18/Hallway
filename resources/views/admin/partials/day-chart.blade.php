{{-- A bar per day, or per week with $unit = 'week'. $days: list of ['date' => Carbon, 'count' => int],
     oldest first (for weeks, the date is the Monday). $id names the summary; $noun is what is
     counted ("new account", "post"). --}}
@php
    $unit ??= 'day';
    $weekly = $unit === 'week';
    $total = $days->sum('count');
    $chartMax = max(1, $days->max('count'));
    $width = 300 / max(1, $days->count());
    $when = fn ($date) => $weekly ? 'Week of '.$date->format('M j') : $date->format('M j');
@endphp
<figure class="mt-5">
    <svg viewBox="0 0 300 120" preserveAspectRatio="none" class="h-44 w-full" role="img" aria-labelledby="{{ $id }}-summary">
        @foreach($days as $i => $day)
            @php($barHeight = $day['count'] ? max(3, round($day['count'] / $chartMax * 112, 1)) : 1)
            <rect x="{{ round($i * $width + $width * 0.15, 2) }}" y="{{ 120 - $barHeight }}" width="{{ round($width * 0.7, 2) }}" height="{{ $barHeight }}" rx="1.5" class="{{ $day['count'] ? 'fill-primary-500 dark:fill-primary-400' : 'fill-slate-200 dark:fill-slate-700' }}"><title>{{ $when($day['date']) }}: {{ $day['count'] }} {{ Str::plural($noun, $day['count']) }}</title></rect>
        @endforeach
    </svg>
    <div class="mt-2 flex justify-between text-xs text-slate-500 dark:text-slate-400" aria-hidden="true">
        <span>{{ $days->first()['date']->format('M j') }}</span><span>{{ $days[intdiv($days->count(), 2)]['date']->format('M j') }}</span><span>{{ $weekly ? 'This week' : 'Today' }}</span>
    </div>
    <figcaption id="{{ $id }}-summary" class="sr-only">{{ $total }} {{ Str::plural($noun, $total) }} in the last {{ $days->count() }} {{ Str::plural($unit, $days->count()) }}, most {{ $weekly ? 'in the week of' : 'on' }} {{ $days->sortByDesc('count')->first()['date']->format('F j') }} ({{ $chartMax }}).</figcaption>
</figure>
