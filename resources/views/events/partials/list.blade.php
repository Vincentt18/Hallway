{{-- The list view: everything coming up, grouped by month, then the last few that happened. --}}
@php($byMonth = $list->getCollection()->groupBy(fn ($event) => $event->starts_at->format('F Y')))
<div class="mt-5 space-y-6">
    @forelse($byMonth as $month => $monthEvents)
        <section aria-labelledby="month-{{ $loop->index }}">
            <h2 id="month-{{ $loop->index }}" class="text-lg font-bold">{{ $month }}</h2>
            <ol class="mt-3 space-y-3">
                @foreach($monthEvents as $event)
                    @include('events.partials.list-item')
                @endforeach
            </ol>
        </section>
    @empty
        <div class="rounded-2xl bg-white shadow-sm dark:bg-slate-900">
            <x-empty-state icon="events" title="No upcoming events">
                <x-slot:description>{{ $isStaff ? 'Add the next school event so students can RSVP.' : 'New school events will appear here.' }}</x-slot:description>
                @if($isStaff)
                    <a href="{{ route('events.create') }}" class="rounded-xl bg-primary-500 px-4 py-2 text-sm font-semibold text-white">Create event</a>
                @endif
            </x-empty-state>
        </div>
    @endforelse
    <div>{{ $list->links() }}</div>

    @if($recent->isNotEmpty() && $list->onFirstPage())
        <section aria-labelledby="recent-events">
            <h2 id="recent-events" class="text-lg font-bold">Recently</h2>
            <ol class="mt-3 space-y-3">
                @foreach($recent as $event)
                    @include('events.partials.list-item', ['past' => true])
                @endforeach
            </ol>
        </section>
    @endif
</div>
