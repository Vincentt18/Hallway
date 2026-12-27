<x-app-layout>
    <x-page :back="route('groups.index')" back-label="Groups">
        <header class="rounded-2xl bg-gradient-to-r from-indigo-100 to-teal-100 p-6 dark:from-indigo-950 dark:to-teal-950">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <span class="text-xs font-bold text-primary-700 dark:text-primary-300">{{ ucfirst($group->type) }} · {{ $group->is_private ? 'Private' : 'Public' }}</span>
                @if($group->canBeManagedBy(auth()->user()))
                    <a href="{{ route('groups.edit', $group) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-white/80 px-3 py-1.5 text-sm font-semibold text-slate-800 hover:bg-white dark:bg-slate-900/70 dark:text-slate-100 dark:hover:bg-slate-900">
                        <x-icon name="edit" class="h-4 w-4" />Edit group
                    </a>
                @endif
            </div>
            <h1 class="mt-2 text-2xl font-bold">{{ $group->name }}</h1>
            @if($group->description)<p class="mt-2 whitespace-pre-line text-sm text-slate-600 dark:text-slate-300">{{ $group->description }}</p>@endif
        </header>
        <div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_280px]">
            <section>
                @if($canPost)
                    <form method="POST" action="{{ route('posts.store') }}" enctype="multipart/form-data" data-post-form class="mb-4 rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900">
                        @csrf
                        <input type="hidden" name="group_id" value="{{ $group->id }}">
                        <textarea name="body" aria-label="Write a post in this group" rows="3" maxlength="5000" required placeholder="Share an update with this group..." class="w-full resize-none rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800"></textarea>
                        @if($group->is_private)
                            <input type="hidden" name="visibility" value="group">
                        @else
                            <label class="mt-3 flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
                                <span>Audience</span>
                                <select name="visibility" aria-label="Who can see this post" class="rounded-lg border-slate-200 text-xs dark:border-slate-700 dark:bg-slate-800">
                                    <option value="group">Group members</option>
                                    <option value="public">Everyone at school</option>
                                </select>
                            </label>
                        @endif
                        <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3 dark:border-slate-800">
                            <label class="cursor-pointer rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 dark:text-slate-300 focus-within:ring-2 focus-within:ring-primary-500">
                                Photo
                                <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple class="sr-only">
                            </label>
                            <button class="rounded-xl bg-primary-500 px-5 py-2 text-sm font-semibold text-white">Post to group</button>
                        </div>
                        @error('body')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror
                    </form>
                @endif
                <div class="space-y-4">
                    @forelse($posts as $post)<x-post-card :post="$post" />@empty<div class="rounded-2xl bg-white p-8 text-center text-sm text-slate-500 dark:bg-slate-900 dark:text-slate-400">No posts yet.</div>@endforelse
                </div>
            </section>
            <aside class="space-y-4">
                <div class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                    <h2 class="font-bold">Members</h2>
                    <div class="mt-3 space-y-2">@foreach($members as $member)<a href="{{ route('profile.show', $member) }}" class="flex items-center gap-2 text-sm hover:text-primary-600 dark:hover:text-primary-300"><x-avatar :user="$member" size="xs" /><span class="truncate">{{ $member->name }}</span></a>@endforeach</div>
                    @if(($membership->role ?? null) === 'owner' || ($membership->role ?? null) === 'moderator')
                        @if($pendingMembers->isNotEmpty())
                            <h3 class="mt-5 font-bold text-sm">Join requests</h3>
                            <div class="mt-2 space-y-2">
                                @foreach($pendingMembers as $pending)
                                    <div class="flex items-center justify-between text-sm">
                                        <span>{{ $pending->name }}</span>
                                        <div class="flex gap-2">
                                            <form method="POST" action="{{ route('groups.members.approve',[$group,$pending]) }}">@csrf @method('PATCH')<button class="text-xs font-bold text-primary-600 dark:text-primary-300">Approve</button></form>
                                            <form method="POST" action="{{ route('groups.members.reject',[$group,$pending]) }}">@csrf @method('DELETE')<button class="text-xs text-rose-500">Decline</button></form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @endif
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                    <h2 class="font-bold">Shared files</h2>
                    <form method="POST" action="{{ route('groups.files.store',$group) }}" enctype="multipart/form-data" class="mt-3">@csrf<input type="file" name="file" aria-label="File to share with the group" required accept=".pdf,.docx,image/jpeg,image/png,image/webp" class="w-full text-xs"><button class="mt-2 rounded-lg bg-primary-500 px-3 py-2 text-xs font-bold text-white">Upload</button></form>
                    <div class="mt-3 space-y-2">@foreach($files as $file)<a href="{{ route('groups.files.download',$file) }}" class="block truncate text-sm text-primary-600 dark:text-primary-300">{{ $file->name }}</a>@endforeach</div>
                </div>
            </aside>
        </div>
    </x-page>
</x-app-layout>
