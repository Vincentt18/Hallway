<x-app-layout>
    <form method="POST" action="{{ route('events.store') }}" enctype="multipart/form-data" class="mx-auto max-w-xl rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900">
        @csrf
        <h1 class="text-2xl font-bold">Create event</h1>
        <div class="mt-5 space-y-4">
            <div><label class="text-sm font-semibold">Title</label><input name="title" required maxlength="150" class="mt-1 w-full rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800"></div>
            <div><label class="text-sm font-semibold">Description</label><textarea name="description" rows="4" class="mt-1 w-full rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800"></textarea></div>
            <div><label class="text-sm font-semibold">Location</label><input name="location" maxlength="255" class="mt-1 w-full rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800"></div>
            <div class="grid gap-4 sm:grid-cols-2"><div><label class="text-sm font-semibold">Starts</label><input type="datetime-local" name="starts_at" required class="mt-1 w-full rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800"></div><div><label class="text-sm font-semibold">Ends</label><input type="datetime-local" name="ends_at" class="mt-1 w-full rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800"></div></div>
            <div><label class="text-sm font-semibold">Cover image</label><input type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full text-sm"></div>
        </div>
        <button class="mt-6 rounded-xl bg-primary-500 px-5 py-3 text-sm font-bold text-white">Publish event</button>
    </form>
</x-app-layout>
