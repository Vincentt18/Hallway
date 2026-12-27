<x-app-layout>
    <x-page width="narrow" title="Create group" description="A space for a club, class or team to post updates and share files." :back="route('groups.index')" back-label="Groups">
    <form method="POST" action="{{ route('groups.store') }}" class="mt-5 rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900 [&>div:first-of-type]:mt-0">
        @csrf
        @include('groups.partials.form', ['group' => null])
        <div class="mt-6 flex items-center justify-end gap-3">
            <a href="{{ route('groups.index') }}" class="rounded-xl px-4 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Cancel</a>
            <button class="rounded-xl bg-primary-500 px-5 py-3 text-sm font-bold text-white hover:bg-primary-600">Create group</button>
        </div>
    </form>
    </x-page>
</x-app-layout>
