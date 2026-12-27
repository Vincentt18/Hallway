<x-app-layout :title="'Manage events'">
    <div class="mx-auto max-w-5xl">
        <h1 class="text-2xl font-bold">Events</h1>
        <div class="mt-5 grid gap-3 sm:grid-cols-2">
            @forelse($events as $event)
                <div class="flex flex-col rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                    <h2 class="font-bold">{{ $event->title }}</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $event->starts_at->format('D, M j, Y \\a\\t g:i A') }}@if($event->hasEnded()) · Ended @endif</p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">By {{ $event->creator->name }} · {{ $event->rsvps_count }} {{ Str::plural('response', $event->rsvps_count) }}</p>
                    <div class="mt-4 flex gap-2">
                        <a href="{{ route('events.show', $event) }}" class="rounded-lg px-3 py-1.5 text-sm font-semibold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">Open</a>
                        <a href="{{ route('events.edit', $event) }}" class="rounded-lg px-3 py-1.5 text-sm font-semibold text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-slate-800">Edit or cancel</a>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500 dark:text-slate-400">No events yet.</p>
            @endforelse
        </div>
        <div class="mt-5">{{ $events->links() }}</div>
    </div>
</x-app-layout>
