<x-app-layout>
    <div class="mx-auto max-w-5xl">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold">Groups</h1>
            @if(in_array(auth()->user()->role,['teacher','admin']))
                <a href="{{ route('groups.create') }}" class="rounded-xl bg-primary-500 px-4 py-2.5 text-sm font-bold text-white">Create group</a>
            @endif
        </div>
        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($groups as $group)
                <article class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                    <span class="rounded-full bg-indigo-50 px-2 py-1 text-xs font-bold text-primary-600 dark:text-primary-300">{{ ucfirst($group->type) }}</span>
                    <h2 class="mt-3 font-bold">{{ $group->name }}</h2>
                    <p class="mt-2 line-clamp-3 text-sm text-slate-500 dark:text-slate-400">{{ $group->description }}</p>
                    <div class="mt-4 flex items-center justify-between">
                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ $group->members_count }} members</span>
                        @if($joinedIds->contains($group->id))
                            <a href="{{ route('groups.show',$group) }}" class="text-sm font-bold text-primary-600 dark:text-primary-300">Open</a>
                        @else
                            <button type="button" data-group-join="{{ $group->id }}" class="rounded-lg bg-primary-500 px-3 py-2 text-xs font-bold text-white">{{ $group->is_private ? 'Request' : 'Join' }}</button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-6">{{ $groups->links() }}</div>
    </div>
</x-app-layout>
