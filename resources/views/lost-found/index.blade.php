<x-app-layout>
    <x-page title="Lost & Found" description="Lost something, or found something that isn't yours? Post it here.">
        <x-slot:actions>
            <button type="button" data-toggle-target="[data-lost-form]" class="inline-flex items-center gap-2 rounded-xl bg-primary-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-600"><x-icon name="plus" class="h-4 w-4" />Post item</button>
        </x-slot:actions>
        <form data-lost-form method="POST" action="{{ route('lost-found.store') }}" enctype="multipart/form-data" class="mt-5 hidden rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">@csrf
            <div class="grid gap-3 sm:grid-cols-2"><input name="title" aria-label="Item name" required maxlength="150" placeholder="Item title" class="rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800"><select name="status" aria-label="Lost, found or claimed" class="rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800"><option value="lost">Lost</option><option value="found">Found</option></select></div>
            <input name="location" aria-label="Where it was lost or found" placeholder="Location" class="mt-3 w-full rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800">
            <textarea name="description" aria-label="Description of the item" required rows="3" placeholder="Describe the item" class="mt-3 w-full rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800"></textarea>
            <input type="file" name="photo" aria-label="Photo of the item" accept="image/jpeg,image/png,image/webp" class="mt-3 text-sm"><button class="ml-3 rounded-lg bg-primary-500 px-4 py-2 text-sm font-bold text-white">Submit</button>
        </form>
        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse($items as $item)
                <article class="overflow-hidden rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                    @if($item->photo)<img src="{{ Storage::url($item->photo) }}" alt="{{ $item->title }}" class="h-40 w-full object-cover">@else<div class="h-40 bg-slate-100 dark:bg-slate-800"></div>@endif
                    <div class="p-4"><span class="rounded-full px-2 py-1 text-xs font-bold {{ $item->status==='lost'?'bg-rose-50 text-rose-600':'bg-teal-50 text-teal-700' }}">{{ ucfirst($item->status) }}</span><h2 class="mt-3 font-bold">{{ $item->title }}</h2><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $item->description }}</p></div>
                </article>
            @empty
                <div class="rounded-2xl bg-white shadow-sm sm:col-span-2 lg:col-span-3 dark:bg-slate-900">
                    <x-empty-state icon="lost-found" title="Nothing lost or found right now">
                        <x-slot:description>Lost something, or found something that isn't yours? Post it so its owner can find it.</x-slot:description>
                        <button type="button" data-toggle-target="[data-lost-form]" class="rounded-xl bg-primary-500 px-4 py-2 text-sm font-semibold text-white">Post an item</button>
                    </x-empty-state>
                </div>
            @endforelse
        </div>
    </x-page>
</x-app-layout>
