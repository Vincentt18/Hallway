<x-app-layout>
    <div class="mx-auto max-w-6xl">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold">{{ $current->format('F Y') }}</h1>
            <div class="flex gap-2">
                <a href="{{ route('events.index',['month'=>$current->copy()->subMonth()->format('Y-m')]) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm dark:border-slate-700" aria-label="Previous month">←</a>
                <a href="{{ route('events.index',['month'=>$current->copy()->addMonth()->format('Y-m')]) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm dark:border-slate-700" aria-label="Next month">→</a>
                @if(in_array(auth()->user()->role,['teacher','admin']))<a href="{{ route('events.create') }}" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-bold text-white">Create event</a>@endif
            </div>
        </div>
        <div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_280px]">
            <section class="rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900">
                <div class="grid grid-cols-7 text-center text-xs font-bold text-slate-500 dark:text-slate-400">@foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $day)<span>{{ $day }}</span>@endforeach</div>
                <div class="mt-3 grid grid-cols-7 gap-px overflow-hidden rounded-xl border border-slate-100 bg-slate-100 dark:border-slate-800 dark:bg-slate-800">
                    @for($i=0;$i<$current->copy()->startOfMonth()->dayOfWeekIso-1;$i++)<div class="min-h-24 bg-white dark:bg-slate-900"></div>@endfor
                    @for($day=1;$day<=$current->daysInMonth;$day++)
                        @php($date=$current->copy()->day($day))
                        <div class="min-h-24 p-2 {{ $date->isToday() ? 'bg-primary-50 dark:bg-primary-500/10' : 'bg-white dark:bg-slate-900' }}" @if($date->isToday()) aria-current="date" @endif>
                            @if($date->isToday())
                                <span class="inline-grid h-6 w-6 place-items-center rounded-full bg-primary-500 text-xs font-bold text-white" title="Today">{{ $day }}</span><span class="sr-only"> (today)</span>
                            @else
                                <span class="text-xs text-slate-500 dark:text-slate-400">{{ $day }}</span>
                            @endif
                            @foreach($events->filter(fn($event)=>$event->starts_at->isSameDay($date))->take(3) as $event)
                                <a href="{{ route('events.show',$event) }}" class="mt-1 block truncate rounded-md bg-indigo-50 px-1 py-1 text-[10px] font-bold text-primary-600 dark:bg-indigo-950 dark:text-primary-300">{{ $event->title }}</a>
                            @endforeach
                        </div>
                    @endfor
                </div>
                @if($events->isEmpty())
                    <p class="mt-3 text-center text-sm text-slate-500 dark:text-slate-400">No events in {{ $current->format('F') }}. Use the arrows to look at other months.</p>
                @endif
            </section>
            <aside class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                <h2 class="font-bold">Upcoming</h2>
                <div class="mt-3 space-y-3">
                    @forelse($upcoming as $event)<a href="{{ route('events.show',$event) }}" class="block rounded-xl border border-slate-100 p-3 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800"><span class="text-xs font-bold text-primary-600 dark:text-primary-300">{{ $event->starts_at->isToday() ? 'Today, '.$event->starts_at->format('g:i A') : $event->starts_at->format('M j, g:i A') }}</span><p class="mt-1 text-sm font-semibold">{{ $event->title }}</p></a>
                    @empty
                        <x-empty-state icon="events" title="No upcoming events" compact>
                            <x-slot:description>{{ in_array(auth()->user()->role, ['teacher', 'admin']) ? 'Add the next school event so students can RSVP.' : 'New school events will appear here.' }}</x-slot:description>
                        </x-empty-state>
                    @endforelse
                </div>
            </aside>
        </div>
    </div>
</x-app-layout>
