<x-app-layout :title="'Manage groups'">
    <div class="mx-auto max-w-5xl">
        <h1 class="text-2xl font-bold">Groups</h1>
        <div class="mt-5 grid gap-3 sm:grid-cols-2">
            @forelse($groups as $group)
                <div class="flex flex-col rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                    <h2 class="font-bold">{{ $group->name }}</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ ucfirst($group->type) }} · {{ $group->is_private ? 'Private' : 'Public' }} · {{ $group->members_count }} {{ Str::plural('member', $group->members_count) }}</p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Owned by {{ $group->owner->name }}</p>
                    <div class="mt-4 flex gap-2">
                        <a href="{{ route('groups.show', $group) }}" class="rounded-lg px-3 py-1.5 text-sm font-semibold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">Open</a>
                        <a href="{{ route('groups.edit', $group) }}" class="rounded-lg px-3 py-1.5 text-sm font-semibold text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-slate-800">Edit or delete</a>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500 dark:text-slate-400">No groups yet.</p>
            @endforelse
        </div>
        <div class="mt-5">{{ $groups->links() }}</div>
    </div>
</x-app-layout>
