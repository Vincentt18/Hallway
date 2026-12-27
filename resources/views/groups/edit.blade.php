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

        <section class="mt-5 rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900" aria-labelledby="transfer-title">
            <h2 id="transfer-title" class="font-bold">Transfer ownership</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                The owner can edit or delete the group and approve join requests. Only teachers and administrators who are members can own it.
                @if($group->owner_id === auth()->id()) You'll stay in the group as a member. @endif
            </p>
            @if($candidates->isEmpty())
                <p class="mt-3 rounded-xl bg-slate-50 p-3 text-sm text-slate-600 dark:bg-slate-800 dark:text-slate-300">There's nobody to hand it to yet. Ask another teacher to join the group, and they'll show up here.</p>
            @else
                <form method="POST" action="{{ route('groups.transfer', $group) }}" data-confirm-button="Hand it over" data-confirm="Hand this group over? Only the new owner or an administrator can change it back." class="mt-4 flex flex-wrap items-end gap-3">
                    @csrf
                    <div class="min-w-0 flex-1">
                        <label for="new_owner_id" class="text-sm font-semibold">New owner</label>
                        <select id="new_owner_id" name="new_owner_id" required class="mt-1 w-full rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800">
                            <option value="">Choose a teacher…</option>
                            @foreach($candidates as $candidate)
                                <option value="{{ $candidate->id }}" @selected((int) old('new_owner_id') === $candidate->id)>{{ $candidate->name }}{{ $candidate->role === 'admin' ? ' (administrator)' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white hover:bg-slate-700 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200">Transfer</button>
                </form>
                <x-input-error :messages="$errors->get('new_owner_id')" class="mt-1" />
            @endif
        </section>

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
