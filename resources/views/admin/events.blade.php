<x-app-layout>
    <div class="mx-auto max-w-5xl"><h1 class="text-2xl font-bold">Events</h1><div class="mt-5 grid gap-3 sm:grid-cols-2">@foreach($events as $event)<div class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900"><h2 class="font-bold">{{ $event->title }}</h2><p class="mt-2 text-sm text-slate-500 dark:text-slate-400">{{ $event->starts_at->format('M d, Y') }}</p></div>@endforeach</div></div>
</x-app-layout>
