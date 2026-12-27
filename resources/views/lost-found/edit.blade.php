<x-app-layout>
    <x-page title="Edit item" :description="$item->title" width="narrow" :back="route('lost-found.index')" back-label="Lost & Found" back-history>
        <form method="POST" action="{{ route('lost-found.update', $item) }}" enctype="multipart/form-data" class="mt-5 rounded-2xl bg-white p-5 shadow-sm sm:p-6 dark:bg-slate-900">
            @csrf @method('PATCH')
            @include('lost-found.partials.form', ['item' => $item])
            <div class="mt-5 flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                <a href="{{ route('lost-found.index') }}" class="rounded-xl px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Cancel</a>
                <button class="rounded-xl bg-primary-500 px-5 py-2 text-sm font-bold text-white hover:bg-primary-600">Save changes</button>
            </div>
        </form>
    </x-page>
</x-app-layout>
