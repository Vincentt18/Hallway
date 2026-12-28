@php
    $isStaff = in_array(auth()->user()->role, ['teacher', 'admin']);
    $isThisMonth = $current->isSameMonth(now());
    $byDay = $events->groupBy(fn ($event) => $event->starts_at->toDateString());
    // Every day of the month with an event or a school date (holiday, exams…), for phones.
    $phoneDays = collect(range(1, $current->daysInMonth))
        ->map(fn ($day) => $current->copy()->day($day))
        ->map(fn ($date) => ['date' => $date, 'events' => $byDay->get($date->toDateString(), collect()), 'dates' => $schoolDates->filter(fn ($schoolDate) => $schoolDate->covers($date))])
        ->filter(fn ($day) => $day['events']->isNotEmpty() || $day['dates']->isNotEmpty())
        ->values();
@endphp
<x-app-layout>
    <x-page title="Events" description="School events, trips and activities, with holidays and exam weeks. Open an event to say if you're going.">
        <x-slot:actions>
            {{-- Phones always see the month as a list, so the switch only means something wider. --}}
            <div class="hidden rounded-xl bg-white p-1 shadow-sm sm:inline-flex dark:bg-slate-900" role="group" aria-label="Show events as">
                @foreach(['month' => 'Month', 'list' => 'List'] as $key => $label)
                    <a href="{{ route('events.index', $key === 'list' ? ['view' => 'list'] : []) }}" @if($view === $key) aria-current="page" @endif
                       class="rounded-lg px-3 py-1.5 text-sm font-semibold {{ $view === $key ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">{{ $label }}</a>
                @endforeach
            </div>
            @if($isStaff)
                <a href="{{ route('events.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-primary-500 px-4 py-2 text-sm font-bold text-white hover:bg-primary-600">
                    <x-icon name="plus" class="h-4 w-4" />Create event
                </a>
            @endif
        </x-slot:actions>

        @if($view === 'list')
            @include('events.partials.list')
        @else
        <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-bold">{{ $current->format('F Y') }}</h2>
            <div class="flex items-center gap-2">
                @unless($isThisMonth)
                    <a href="{{ route('events.index') }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800">Today</a>
                @endunless
                <a href="{{ route('events.index',['month'=>$current->copy()->subMonth()->format('Y-m')]) }}" class="grid h-9 w-9 place-items-center rounded-lg border border-slate-200 hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800" aria-label="Previous month">
                    <x-icon name="chevron-left" class="h-4 w-4" />
                </a>
                <a href="{{ route('events.index',['month'=>$current->copy()->addMonth()->format('Y-m')]) }}" class="grid h-9 w-9 place-items-center rounded-lg border border-slate-200 hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800" aria-label="Next month">
                    <x-icon name="chevron-right" class="h-4 w-4" />
                </a>
            </div>
        </div>
        <div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_280px]">
            <section class="rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900" aria-label="Events in {{ $current->format('F') }}">
                {{-- Phones: the month as a list of days with events or school dates, since names don't fit in a 7-column grid. --}}
                @if($phoneDays->isNotEmpty())
                    <ol class="space-y-3 sm:hidden" data-month-list>
                        @foreach($phoneDays as ['date' => $date, 'events' => $dayEvents, 'dates' => $dayDates])
                            <li class="flex gap-3 rounded-xl p-2 {{ $date->isToday() ? 'bg-primary-50 dark:bg-primary-500/10' : '' }}" @if($date->isToday()) aria-current="date" @endif>
                                <div class="w-12 shrink-0 text-center">
                                    <span class="block text-[11px] font-bold uppercase {{ $date->isToday() ? 'text-primary-700 dark:text-primary-300' : 'text-slate-500 dark:text-slate-400' }}">{{ $date->isToday() ? 'Today' : $date->format('D') }}</span>
                                    <span class="block text-2xl font-bold leading-tight">{{ $date->format('j') }}</span>
                                </div>
                                <div class="min-w-0 flex-1 space-y-2">
                                    @foreach($dayDates as $schoolDate)
                                        <p class="rounded-xl px-3 py-2 text-sm font-semibold {{ $schoolDate->kindClass() }}">{{ $schoolDate->title }} <span class="text-xs font-normal">· {{ $schoolDate->kindLabel() }}</span></p>
                                    @endforeach
                                    @foreach($dayEvents as $event)
                                        <a href="{{ route('events.show',$event) }}" class="block rounded-xl border border-slate-100 bg-white p-3 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:hover:bg-slate-800">
                                            <p class="font-semibold">{{ $event->title }}</p>
                                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                                {{ $event->starts_at->format('g:i A') }}@if($event->location) · {{ $event->location }}@endif
                                            </p>
                                        </a>
                                    @endforeach
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif

                {{-- Wider screens: the month grid. --}}
                <div class="hidden sm:block" data-month-grid>
                    <div class="grid grid-cols-7 text-center text-xs font-bold text-slate-500 dark:text-slate-400">@foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $day)<span>{{ $day }}</span>@endforeach</div>
                    <div class="mt-3 grid grid-cols-7 gap-px overflow-hidden rounded-xl border border-slate-100 bg-slate-100 dark:border-slate-800 dark:bg-slate-800">
                        @for($i=0;$i<$current->copy()->startOfMonth()->dayOfWeekIso-1;$i++)<div class="min-h-24 bg-white dark:bg-slate-900"></div>@endfor
                        @for($day=1;$day<=$current->daysInMonth;$day++)
                            @php($date=$current->copy()->day($day))
                            @php($dayEvents=$byDay->get($date->toDateString(), collect()))
                            <div class="min-h-24 p-2 {{ $date->isToday() ? 'bg-primary-50 dark:bg-primary-500/10' : 'bg-white dark:bg-slate-900' }}" @if($date->isToday()) aria-current="date" @endif>
                                @if($date->isToday())
                                    <span class="inline-grid h-6 w-6 place-items-center rounded-full bg-primary-500 text-xs font-bold text-white" title="Today">{{ $day }}</span><span class="sr-only"> (today)</span>
                                @else
                                    <span class="text-xs text-slate-500 dark:text-slate-400">{{ $day }}</span>
                                @endif
                                @foreach($schoolDates->filter(fn ($schoolDate) => $schoolDate->covers($date)) as $schoolDate)
                                    <span title="{{ $schoolDate->kindLabel() }} · {{ $schoolDate->rangeLabel() }}" class="mt-1 block truncate rounded-md px-1.5 py-0.5 text-[11px] font-bold leading-tight {{ $schoolDate->kindClass() }}" data-school-date>{{ $schoolDate->title }}</span>
                                @endforeach
                                @foreach($dayEvents->take(3) as $event)
                                    <a href="{{ route('events.show',$event) }}" title="{{ $event->starts_at->format('g:i A') }} · {{ $event->title }}" class="mt-1 line-clamp-2 break-words rounded-md bg-indigo-50 px-1.5 py-1 text-[11px] font-bold leading-tight text-primary-700 hover:bg-indigo-100 dark:bg-indigo-950 dark:text-primary-300 dark:hover:bg-indigo-900">{{ $event->title }}</a>
                                @endforeach
                                @if($dayEvents->count() > 3)
                                    <span class="mt-1 block px-1 text-[10px] font-semibold text-slate-500 dark:text-slate-400">+{{ $dayEvents->count() - 3 }} more</span>
                                @endif
                            </div>
                        @endfor
                    </div>
                </div>
                @if($events->isEmpty() && $schoolDates->isEmpty())
                    <p class="mt-3 text-center text-sm text-slate-500 dark:text-slate-400">No events in {{ $current->format('F') }}. Use the arrows to look at other months.</p>
                @endif
                <ul class="mt-3 flex flex-wrap gap-2 text-[11px] font-bold" aria-label="Colours">
                    <li class="rounded-md bg-indigo-50 px-1.5 py-0.5 text-primary-700 dark:bg-indigo-950 dark:text-primary-300">Event</li>
                    @foreach(\App\Models\SchoolDate::KINDS as $kind)
                        <li class="rounded-md px-1.5 py-0.5 {{ $kind['class'] }}">{{ $kind['label'] }}</li>
                    @endforeach
                </ul>
            </section>
            <div class="space-y-5">
            @include('events.partials.school-dates')
            {{-- Phones already list this month's events above, so there the upcoming box only
                 shows when this month has none. --}}
            <aside class="{{ $events->isEmpty() ? '' : 'hidden sm:block' }} rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                <h2 class="font-bold">Upcoming</h2>
                <div class="mt-3 space-y-3">
                    @forelse($upcoming as $event)<a href="{{ route('events.show',$event) }}" class="block rounded-xl border border-slate-100 p-3 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800"><span class="text-xs font-bold text-primary-700 dark:text-primary-300">{{ $event->starts_at->isToday() ? 'Today, '.$event->starts_at->format('g:i A') : $event->starts_at->format('M j, g:i A') }}</span><p class="mt-1 text-sm font-semibold">{{ $event->title }}</p></a>
                    @empty
                        <x-empty-state icon="events" title="No upcoming events" compact>
                            <x-slot:description>{{ $isStaff ? 'Add the next school event so students can RSVP.' : 'New school events will appear here.' }}</x-slot:description>
                        </x-empty-state>
                        @if($lastEvent)
                            <a href="{{ route('events.show', $lastEvent) }}" class="block rounded-xl border border-slate-100 p-3 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800">
                                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Last event · {{ $lastEvent->starts_at->format('M j') }}</span>
                                <p class="mt-1 text-sm font-semibold">{{ $lastEvent->title }}</p>
                            </a>
                        @endif
                    @endforelse
                </div>
            </aside>
            </div>
        </div>
        @endif
    </x-page>
</x-app-layout>
