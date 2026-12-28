<x-app-layout :title="$group->name">
    <x-page :back="route('groups.index')" back-label="Groups">
        <header class="rounded-2xl bg-gradient-to-r from-indigo-100 to-teal-100 p-6 dark:from-indigo-950 dark:to-teal-950">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <span class="text-xs font-bold text-primary-700 dark:text-primary-300">@if($group->is_official)<span class="mr-1 rounded-full bg-primary-500 px-2 py-0.5 text-[11px] text-white">Official</span>@endif{{ ucfirst($group->type) }} · {{ $group->is_private ? 'Private' : 'Public' }}</span>
                @if($group->canBeManagedBy(auth()->user()))
                    <a href="{{ route('groups.edit', $group) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-white/80 px-3 py-1.5 text-sm font-semibold text-slate-800 hover:bg-white dark:bg-slate-900/70 dark:text-slate-100 dark:hover:bg-slate-900">
                        <x-icon name="edit" class="h-4 w-4" />Edit group
                    </a>
                @endif
            </div>
            <h1 class="mt-2 text-2xl font-bold">{{ $group->name }}</h1>
            @if($group->description)<p class="mt-2 whitespace-pre-line text-sm text-slate-600 dark:text-slate-300">{{ $group->description }}</p>@endif
            @if($group->meeting_times)<p class="mt-2 flex items-center gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200"><x-icon name="events" class="h-4 w-4" />Meets {{ $group->meeting_times }}</p>@endif
        </header>
        <div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_280px]">
            <section>
                @if($canPost)
                    <form method="POST" action="{{ route('posts.store') }}" enctype="multipart/form-data" data-post-form class="mb-4 rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900">
                        @csrf
                        <input type="hidden" name="group_id" value="{{ $group->id }}">
                        <input type="hidden" name="_draft" value="post-group-{{ $group->id }}"><textarea name="body" data-draft="post-group-{{ $group->id }}" aria-label="Write a post in this group" rows="3" maxlength="5000" required placeholder="Share an update with this group..." class="w-full resize-none rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800"></textarea>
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
                    @if($posts->hasPages())<div class="mt-6">{{ $posts->links() }}</div>@endif
                </div>
            </section>
            <aside class="space-y-4">
                @if($canPost)
                    @include('groups.partials.tasks')
                @endif
                <div class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                    <h2 class="font-bold">Members</h2>
                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">Owned by {{ $group->owner->name }}<x-report-button type="group" :id="$group->id" :owner="$group->owner_id" label="Report group" class="ml-2" /></p>
                    <div class="mt-3 space-y-2">
                        @foreach($members as $member)
                            <a href="{{ route('profile.show', $member) }}" class="flex items-center gap-2 text-sm hover:text-primary-600 dark:hover:text-primary-300">
                                <x-avatar :user="$member" size="xs" /><span class="min-w-0 flex-1 truncate">{{ $member->name }}</span>
                                @if($member->pivot->officer_title)<span class="shrink-0 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-bold text-amber-800 dark:bg-amber-500/15 dark:text-amber-200">{{ $member->pivot->officer_title }}</span>@endif
                                @if($member->id === $group->owner_id)<span class="shrink-0 rounded-full bg-primary-50 px-2 py-0.5 text-[11px] font-bold text-primary-700 dark:bg-primary-500/20 dark:text-primary-200">Owner</span>@endif
                            </a>
                        @endforeach
                    </div>
                    @if($membership && $membership->status === 'approved')
                        <div class="mt-4 border-t border-slate-100 pt-4 dark:border-slate-800">
                            @if($group->owner_id === auth()->id())
                                <p class="text-xs text-slate-500 dark:text-slate-400">You own this group. To leave it, first hand it to another teacher in <a href="{{ route('groups.edit', $group) }}" class="font-semibold text-primary-700 hover:underline dark:text-primary-300">Edit group</a>.</p>
                            @else
                                <form method="POST" action="{{ route('groups.leave', $group) }}" data-confirm="Leave {{ $group->name }}?{{ $group->is_private ? ' It is private, so you will need to ask again to rejoin.' : '' }}">
                                    @csrf @method('DELETE')
                                    <button class="rounded-lg px-3 py-1.5 text-sm font-semibold text-rose-700 hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-500/10">Leave group</button>
                                </form>
                            @endif
                        </div>
                    @endif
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
                    @if($canPost)
                        <form method="POST" action="{{ route('groups.files.store',$group) }}" enctype="multipart/form-data" class="mt-3">@csrf<input type="file" name="file" data-max-kb="{{ \App\Support\Uploads::groupFileKb() }}" aria-label="File to share with the group" required accept=".pdf,.docx,image/jpeg,image/png,image/webp" class="w-full text-xs"><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">PDF, Word or a photo, up to {{ \App\Support\Uploads::label(\App\Support\Uploads::groupFileKb()) }}.</p><button class="mt-2 rounded-lg bg-primary-500 px-3 py-2 text-xs font-bold text-white">Upload</button></form>
                    @endif
                    @if($files->isEmpty())
                        <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">No files shared yet.</p>
                    @else
                        <ul class="mt-3 space-y-3">
                            @foreach($files as $file)
                                <li class="flex items-start gap-2">
                                    <div class="min-w-0 flex-1">
                                        @if($canPost)
                                            <a href="{{ route('groups.files.download',$file) }}" class="block truncate text-sm font-semibold text-primary-600 hover:underline dark:text-primary-300">{{ $file->name }}</a>
                                        @else
                                            <span class="block truncate text-sm font-semibold">{{ $file->name }}</span>
                                        @endif
                                        <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ $file->uploader->name }} · {{ Number::fileSize($file->size) }} · {{ $file->created_at->diffForHumans() }}</span>
                                    </div>
                                    @if($canPost)
                                        <x-report-button type="group_file" :id="$file->id" :owner="$file->uploaded_by" class="shrink-0 rounded-lg px-2 py-1" aria-label="Report {{ $file->name }}" />
                                    @endif
                                    @if($canManageFiles || $file->uploaded_by === auth()->id())
                                        <form method="POST" action="{{ route('groups.files.destroy', $file) }}" data-confirm="Delete {{ $file->name }}? Nobody in the group will be able to download it any more.">
                                            @csrf @method('DELETE')
                                            <button class="shrink-0 rounded-lg px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50 dark:text-red-300 dark:hover:bg-red-500/10" aria-label="Delete {{ $file->name }}">Delete</button>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        @unless($canPost)
                            <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">Join the group to download its files.</p>
                        @endunless
                    @endif
                </div>
            </aside>
        </div>
    </x-page>
</x-app-layout>
