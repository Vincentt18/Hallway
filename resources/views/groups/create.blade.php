<x-app-layout>
    <form method="POST" action="{{ route('groups.store') }}" class="mx-auto max-w-xl rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900">
        @csrf
        <h1 class="text-2xl font-bold">Create group</h1>
        <div class="mt-5">
            <label for="name" class="text-sm font-semibold">Name</label>
            <input id="name" name="name" required maxlength="100" class="mt-1 w-full rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800">
        </div>
        <div class="mt-4">
            <label for="description" class="text-sm font-semibold">Description</label>
            <textarea id="description" name="description" rows="4" class="mt-1 w-full rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800"></textarea>
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div><label for="type" class="text-sm font-semibold">Type</label><select id="type" name="type" class="mt-1 w-full rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800"><option value="club">Club</option><option value="class">Class</option><option value="general">General</option></select></div>
            <label class="mt-6 flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="is_private" value="1" class="rounded text-primary-500 dark:text-primary-300"> Private group</label>
        </div>
        <button class="mt-6 rounded-xl bg-primary-500 px-5 py-3 text-sm font-bold text-white">Create group</button>
    </form>
</x-app-layout>
