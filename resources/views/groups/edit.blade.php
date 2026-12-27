<x-app-layout>
    <x-page width="narrow" title="Edit group" :back="route('groups.show', $group)" :back-label="$group->name">
        <form method="POST" action="{{ route('groups.update', $group) }}" class="mt-5 rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900 [&>div:first-of-type]:mt-0">
            @csrf
            @method('PATCH')
            @include('groups.partials.form', ['group' => $group])
            <div class="mt-6 flex items-center justify-end gap-3">
                <a href="{{ route('groups.show', $group) }}" class="rounded-xl px-4 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Cancel</a>
                <button class="rounded-xl bg-primary-500 px-5 py-3 text-sm font-bold text-white hover:bg-primary-600">Save changes</button>
            </div>
        </form>

        <section class="mt-5 rounded-2xl border border-rose-200 bg-white p-6 shadow-sm dark:border-rose-500/30 dark:bg-slate-900">
            <h2 class="font-bold text-rose-700 dark:text-rose-300">Delete group</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                This removes the group for all {{ $group->members_count }} {{ Str::plural('member', $group->members_count) }},
                along with its {{ $group->posts_count }} {{ Str::plural('post', $group->posts_count) }} and {{ $group->files_count }} {{ Str::plural('file', $group->files_count) }}.
                Members will get a notification.
            </p>
            <form method="POST" action="{{ route('groups.destroy', $group) }}" class="mt-4">
                @csrf
                @method('DELETE')
                <label for="confirm_name" class="text-sm font-semibold">Type <span class="font-bold">{{ $group->name }}</span> to confirm</label>
                <input id="confirm_name" name="confirm_name" required autocomplete="off" class="mt-1 w-full rounded-xl border-slate-200 text-sm focus:border-rose-500 focus:ring-rose-500 dark:border-slate-700 dark:bg-slate-800">
                <x-input-error :messages="$errors->get('confirm_name')" class="mt-1" />
                <button class="mt-3 rounded-xl bg-rose-600 px-4 py-2 text-sm font-bold text-white hover:bg-rose-700">Delete this group</button>
            </form>
        </section>
    </x-page>
</x-app-layout>
