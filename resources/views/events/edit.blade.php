@php($attendees = $event->rsvps()->whereIn('status', ['going', 'interested'])->count())
<x-app-layout>
    <div class="mx-auto max-w-xl space-y-5">
        <form method="POST" action="{{ route('events.update', $event) }}" enctype="multipart/form-data" class="rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900">
            @csrf
            @method('PATCH')
            <h1 class="text-2xl font-bold">Edit event</h1>
            @if($attendees)
                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">If you change the time or place, the {{ $attendees }} {{ Str::plural('person', $attendees) }} going or interested will get a notification.</p>
            @endif
            @include('events.partials.form', ['event' => $event])
            <div class="mt-6 flex items-center justify-end gap-3">
                <a href="{{ route('events.show', $event) }}" class="rounded-xl px-4 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Cancel</a>
                <button class="rounded-xl bg-primary-500 px-5 py-3 text-sm font-bold text-white hover:bg-primary-600">Save changes</button>
            </div>
        </form>

        <section class="rounded-2xl border border-rose-200 bg-white p-6 shadow-sm dark:border-rose-500/30 dark:bg-slate-900">
            <h2 class="font-bold text-rose-700 dark:text-rose-300">{{ $event->hasEnded() ? 'Delete event' : 'Cancel event' }}</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                @if($event->hasEnded())
                    Removes this past event from the calendar.
                @else
                    Removes the event from the calendar.@if($attendees) The {{ $attendees }} {{ Str::plural('person', $attendees) }} going or interested will be told it's cancelled.@endif
                @endif
            </p>
            <form method="POST" action="{{ route('events.destroy', $event) }}" data-confirm="{{ $event->hasEnded() ? 'Delete this event?' : 'Cancel this event? This cannot be undone.' }}" class="mt-4">
                @csrf
                @method('DELETE')
                <button class="rounded-xl border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50 dark:border-rose-500/40 dark:text-rose-300 dark:hover:bg-rose-500/10">{{ $event->hasEnded() ? 'Delete event' : 'Cancel event' }}</button>
            </form>
        </section>
    </div>
</x-app-layout>
