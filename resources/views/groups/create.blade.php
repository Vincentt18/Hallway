<x-app-layout>
    <form method="POST" action="{{ route('groups.store') }}" class="mx-auto max-w-xl rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900">
        @csrf
        <h1 class="text-2xl font-bold">Create group</h1>
        @include('groups.partials.form', ['group' => null])
        <div class="mt-6 flex items-center justify-end gap-3">
            <a href="{{ route('groups.index') }}" class="rounded-xl px-4 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Cancel</a>
            <button class="rounded-xl bg-primary-500 px-5 py-3 text-sm font-bold text-white hover:bg-primary-600">Create group</button>
        </div>
    </form>
</x-app-layout>
