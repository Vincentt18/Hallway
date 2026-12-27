@php($past = $past ?? false)
<li>
    <a href="{{ route('events.show', $event) }}" class="flex items-center gap-4 rounded-2xl bg-white p-4 shadow-sm hover:bg-slate-50 dark:bg-slate-900 dark:hover:bg-slate-800 {{ $past ? 'opacity-80' : '' }}">
        <span class="grid h-14 w-14 shrink-0 place-items-center rounded-xl text-center leading-none {{ $past ? 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' : 'bg-primary-50 text-primary-700 dark:bg-primary-500/20 dark:text-primary-200' }}">
            <span><span class="block text-[11px] font-bold uppercase">{{ $event->starts_at->isToday() ? 'Today' : $event->starts_at->format('D') }}</span><span class="block text-xl font-bold">{{ $event->starts_at->format('j') }}</span></span>
        </span>
        <span class="min-w-0 flex-1">
            <span class="block font-semibold">{{ $event->title }}</span>
            <span class="mt-0.5 block text-sm text-slate-500 dark:text-slate-400">
                {{ $event->starts_at->format('M j, g:i A') }}@if($event->location) · {{ $event->location }}@endif
            </span>
        </span>
        <span class="hidden shrink-0 text-xs text-slate-500 sm:block dark:text-slate-400">{{ $event->rsvps_count }} {{ Str::plural('response', $event->rsvps_count) }}</span>
    </a>
</li>
