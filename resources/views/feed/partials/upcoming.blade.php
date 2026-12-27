<section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
    <div class="flex items-center justify-between">
        <h2 class="font-bold">Upcoming</h2>
        <a href="{{ route('events.index') }}" class="text-xs font-semibold text-primary-700 hover:underline dark:text-primary-300">Calendar</a>
    </div>
    @forelse($upcoming as $event)
        <a href="{{ route('events.show', $event) }}" class="-mx-2 mt-3 flex items-center gap-3 rounded-xl p-2 hover:bg-slate-50 dark:hover:bg-slate-800">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-primary-50 text-center leading-none text-primary-700 dark:bg-primary-500/20 dark:text-primary-200">
                <span><span class="block text-[10px] font-bold uppercase">{{ $event->starts_at->format('M') }}</span><span class="block text-base font-bold">{{ $event->starts_at->format('j') }}</span></span>
            </span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-semibold">{{ $event->title }}</span>
                <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ $event->starts_at->isToday() ? 'Today' : $event->starts_at->format('D') }}, {{ $event->starts_at->format('g:i A') }}@if($event->location) · {{ $event->location }}@endif</span>
            </span>
        </a>
    @empty
        <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">No upcoming events yet.</p>
        @if($lastEvent)
            <a href="{{ route('events.show', $lastEvent) }}" class="-mx-2 mt-2 flex items-center gap-3 rounded-xl p-2 hover:bg-slate-50 dark:hover:bg-slate-800">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-slate-100 text-center leading-none text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <span><span class="block text-[10px] font-bold uppercase">{{ $lastEvent->starts_at->format('M') }}</span><span class="block text-base font-bold">{{ $lastEvent->starts_at->format('j') }}</span></span>
                </span>
                <span class="min-w-0">
                    <span class="block text-xs font-semibold text-slate-500 dark:text-slate-400">Last event</span>
                    <span class="block truncate text-sm font-semibold">{{ $lastEvent->title }}</span>
                </span>
            </a>
        @endif
        @if(in_array(auth()->user()->role, ['teacher', 'admin']))
            <a href="{{ route('events.create') }}" class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-primary-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-600"><x-icon name="plus" class="h-3.5 w-3.5" />Create event</a>
        @endif
    @endforelse
</section>
