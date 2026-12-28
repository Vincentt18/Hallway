<x-app-layout :title="$event->title">
    <x-page width="narrow" :back="route('events.index')" back-label="Events">
    <article class="overflow-hidden rounded-2xl bg-white shadow-sm dark:bg-slate-900">
        @if($event->cover)<img src="{{ \App\Support\Media::url($event->cover) }}" alt="{{ $event->title }}" class="h-64 w-full object-cover">@else<div class="h-64 bg-gradient-to-r from-indigo-100 to-teal-100 dark:from-indigo-950 dark:to-teal-950"></div>@endif
        <div class="p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <span class="text-sm font-bold text-primary-700 dark:text-primary-300">
                    {{ $event->starts_at->format('D, M j, Y · g:i A') }}@if($event->ends_at) – {{ $event->ends_at->isSameDay($event->starts_at) ? $event->ends_at->format('g:i A') : $event->ends_at->format('M j, g:i A') }}@endif
                </span>
                @if($event->canBeManagedBy(auth()->user()))
                    <a href="{{ route('events.edit', $event) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">
                        <x-icon name="edit" class="h-4 w-4" />Edit event
                    </a>
                @endif
            </div>
            <h1 class="mt-2 text-3xl font-bold">{{ $event->title }}</h1>
            @if($event->location)
                <p class="mt-2 flex items-center gap-1.5 text-sm text-slate-500 dark:text-slate-400"><x-icon name="pin" class="h-4 w-4" />{{ $event->location }}</p>
            @endif
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Organised by {{ $event->creator->name }} · {{ $event->rsvps_count }} {{ Str::plural('response', $event->rsvps_count) }}<x-report-button type="event" :id="$event->id" :owner="$event->creator_id" label="Report event" class="ml-2" /></p>
            @if($event->description)
                <p class="mt-5 whitespace-pre-line leading-7 text-slate-600 dark:text-slate-300">{{ $event->description }}</p>
            @endif

            @unless($event->hasEnded())
                <div class="mt-5 flex flex-wrap items-center gap-2" data-add-to-calendar>
                    <a href="{{ route('events.calendar', $event) }}" download class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">
                        <x-icon name="download" class="h-4 w-4" />Add to calendar
                    </a>
                    <a href="{{ \App\Support\EventCalendar::googleUrl($event) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">
                        <x-icon name="events" class="h-4 w-4" />Google Calendar
                    </a>
                    <span class="text-xs text-slate-500 dark:text-slate-400">The file works with Apple Calendar, Outlook and most phones.</span>
                </div>
            @endunless

            @if($event->hasEnded())
                <p class="mt-6 rounded-xl bg-slate-100 px-4 py-3 text-sm font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">This event has ended.</p>
            @else
                <div class="mt-6 flex flex-wrap gap-2" role="group" aria-label="Will you go?">
                    @foreach(['going'=>'Going','interested'=>'Interested','not_going'=>'Not going'] as $value=>$label)
                        <button type="button" data-event-rsvp="{{ $event->id }}" data-status="{{ $value }}" aria-pressed="{{ $rsvp?->status === $value ? 'true' : 'false' }}" class="rounded-xl px-4 py-2 text-sm font-bold {{ $rsvp?->status === $value ? 'bg-primary-500 text-white' : 'border border-slate-200 dark:border-slate-700' }}">{{ $label }}</button>
                    @endforeach
                </div>
            @endif
        </div>
    </article>
    </x-page>
</x-app-layout>
