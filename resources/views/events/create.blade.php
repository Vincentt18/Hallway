<x-app-layout>
    <x-page width="narrow" title="Create event" description="It goes on the school calendar, and students can say if they're going." :back="route('events.index')" back-label="Events">
    <form method="POST" action="{{ route('events.store') }}" enctype="multipart/form-data" class="mt-5 rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900 [&>div:first-of-type]:mt-0">
        @csrf
        @include('events.partials.form', ['event' => null])
        <div class="mt-6 flex items-center justify-end gap-3">
            <a href="{{ route('events.index') }}" class="rounded-xl px-4 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Cancel</a>
            <button class="rounded-xl bg-primary-500 px-5 py-3 text-sm font-bold text-white hover:bg-primary-600">Publish event</button>
        </div>
    </form>
    </x-page>
</x-app-layout>
