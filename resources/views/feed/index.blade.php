<x-app-layout>
    <div class="mx-auto grid max-w-[940px] gap-6 xl:grid-cols-[minmax(0,1fr)_280px]">
        <section class="mx-auto w-full min-w-0 max-w-[640px]">
            <form method="POST" action="{{ route('posts.store') }}" enctype="multipart/form-data" class="rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900" data-post-form>
                @csrf
                <div class="flex gap-3">
                    <x-avatar :user="auth()->user()" />
                    <textarea name="body" aria-label="Write a post" rows="2" maxlength="5000" required placeholder="Share something with your school..." class="w-full resize-y rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800"></textarea>
                </div>
                {{-- Thumbnails of the chosen photos (filled in by feed.js). --}}
                <div data-photo-preview class="mt-3 hidden grid-cols-4 gap-2 pl-[52px]"></div>
                <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                    <label class="flex cursor-pointer items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 focus-within:ring-2 focus-within:ring-primary-500 dark:text-slate-300 dark:hover:bg-slate-800">
                        <x-icon name="photo" class="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                        <span data-photo-label>Photo</span>
                        <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple data-photo-input class="sr-only">
                    </label>
                    <label class="flex items-center gap-1.5 rounded-lg px-2 text-sm text-slate-600 dark:text-slate-300">
                        <x-icon name="eye" class="h-5 w-5 text-slate-500 dark:text-slate-400" />
                        <select name="visibility" aria-label="Who can see this post" class="rounded-lg border-0 bg-transparent py-1.5 pl-1 pr-8 text-sm font-semibold focus:ring-2 focus:ring-primary-500 dark:bg-slate-900">
                            <option value="public">Everyone at school</option>
                            <option value="friends">Friends only</option>
                        </select>
                    </label>
                    @if(auth()->user()->role !== 'student')
                        <label class="flex items-center gap-2 px-2 text-sm font-semibold text-slate-600 dark:text-slate-300">
                            <input type="checkbox" name="is_announcement" value="1" class="rounded text-primary-500 dark:text-primary-400">
                            Pin as announcement
                        </label>
                    @endif
                    <button type="submit" class="ml-auto rounded-xl bg-primary-500 px-5 py-2 text-sm font-semibold text-white hover:bg-primary-600">Post</button>
                </div>
            </form>
            @error('body')<p class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            @error('images.*')<p class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror

            <div class="mt-4 space-y-4" id="feed">
                @foreach($pinned as $post)
                    <x-post-card :post="$post" pinned />
                @endforeach
                @foreach($posts as $post)
                    <x-post-card :post="$post" />
                @endforeach
                @if($pinned->isEmpty() && $posts->isEmpty())
                    <div class="rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                        <x-empty-state icon="home" title="Your feed is quiet">
                            <x-slot:description>Be the first to share something, or join a group and add friends to see their posts here.</x-slot:description>
                            <a href="{{ route('groups.index') }}" class="rounded-xl bg-primary-500 px-4 py-2 text-sm font-semibold text-white">Find groups</a>
                            <a href="{{ route('friends.index') }}" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold dark:border-slate-700">Find friends</a>
                        </x-empty-state>
                    </div>
                @endif
            </div>
            <div class="mt-6">{{ $posts->links() }}</div>
        </section>
        <aside class="hidden xl:block">
            <div class="sticky top-20 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold">Upcoming</h2>
                    <a href="{{ route('events.index') }}" class="text-xs font-semibold text-primary-600 hover:underline dark:text-primary-300">Calendar</a>
                </div>
                @forelse($upcoming as $event)
                    <a href="{{ route('events.show', $event) }}" class="mt-3 flex items-center gap-3 rounded-xl p-2 -mx-2 hover:bg-slate-50 dark:hover:bg-slate-800">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-primary-50 text-center leading-none text-primary-700 dark:bg-primary-500/20 dark:text-primary-200">
                            <span><span class="block text-[10px] font-bold uppercase">{{ $event->starts_at->format('M') }}</span><span class="block text-base font-bold">{{ $event->starts_at->format('j') }}</span></span>
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-semibold">{{ $event->title }}</span>
                            <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ $event->starts_at->isToday() ? 'Today' : $event->starts_at->format('D') }}, {{ $event->starts_at->format('g:i A') }}@if($event->location) · {{ $event->location }}@endif</span>
                        </span>
                    </a>
                @empty
                    <x-empty-state icon="events" title="No upcoming events" compact>
                        <x-slot:description>School events will show up here.</x-slot:description>
                        @if(in_array(auth()->user()->role, ['teacher', 'admin']))
                            <a href="{{ route('events.create') }}" class="rounded-lg bg-primary-500 px-3 py-1.5 text-xs font-semibold text-white">Create event</a>
                        @endif
                    </x-empty-state>
                @endforelse
            </div>
        </aside>
    </div>
</x-app-layout>
