<x-app-layout>
    <article class="mx-auto max-w-3xl overflow-hidden rounded-2xl bg-white shadow-sm dark:bg-slate-900">
        @if($event->cover)<img src="{{ Storage::url($event->cover) }}" alt="{{ $event->title }}" class="h-64 w-full object-cover">@else<div class="h-64 bg-gradient-to-r from-indigo-100 to-teal-100"></div>@endif
        <div class="p-6">
            <span class="text-sm font-bold text-primary-600 dark:text-primary-300">{{ $event->starts_at->format('M d, Y · g:i A') }}</span>
            <h1 class="mt-2 text-3xl font-bold">{{ $event->title }}</h1>
            @if($event->location)<p class="mt-2 text-sm text-slate-500 dark:text-slate-400">📍 {{ $event->location }}</p>@endif
            <p class="mt-5 leading-7 text-slate-600 dark:text-slate-300">{{ $event->description }}</p>
            <div class="mt-6 flex flex-wrap gap-2">
                @foreach(['going'=>'Going','interested'=>'Interested','not_going'=>'Not going'] as $value=>$label)
                    <button type="button" data-event-rsvp="{{ $event->id }}" data-status="{{ $value }}" class="rounded-xl px-4 py-2 text-sm font-bold {{ $rsvp?->status === $value ? 'bg-primary-500 text-white' : 'border border-slate-200 dark:border-slate-700' }}">{{ $label }}</button>
                @endforeach
            </div>
        </div>
    </article>
</x-app-layout>
