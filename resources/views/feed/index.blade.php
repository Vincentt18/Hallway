<x-app-layout :title="'Home'">
    <x-page class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_300px]">
        <section class="mx-auto w-full min-w-0 max-w-[680px]">
            {{-- Starts as a single line on load (feed.js) and opens up when tapped. --}}
            <form method="POST" action="{{ route('posts.store') }}" enctype="multipart/form-data" class="rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900" data-post-form data-composer @if($errors->any() || old('body')) data-keep-open @endif>
                @csrf
                <div class="flex items-start gap-3">
                    <x-avatar :user="auth()->user()" />
                    <input type="hidden" name="_draft" value="post-home"><textarea name="body" data-draft="post-home" aria-label="Write a post" rows="3" maxlength="5000" required placeholder="Share something with your school..." class="w-full resize-y rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800">{{ old('body') }}</textarea>
                </div>
                {{-- Thumbnails of the chosen photos (filled in by feed.js). --}}
                <div data-photo-preview class="mt-3 hidden grid-cols-4 gap-2 pl-[52px]"></div>
                <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3 dark:border-slate-800" data-composer-tools>
                    <label class="flex cursor-pointer items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 focus-within:ring-2 focus-within:ring-primary-500 dark:text-slate-300 dark:hover:bg-slate-800">
                        <x-icon name="photo" class="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                        <span data-photo-label>Photo</span>
                        <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple data-photo-input class="sr-only">
                    </label>
                    <label class="flex items-center gap-1.5 rounded-lg px-2 text-sm text-slate-600 dark:text-slate-300">
                        <x-icon name="eye" class="h-5 w-5 text-slate-500 dark:text-slate-400" />
                        <select name="visibility" aria-label="Who can see this post" class="rounded-lg border-0 bg-transparent py-1.5 pl-1 pr-8 text-sm font-semibold focus:ring-2 focus:ring-primary-500 dark:bg-slate-900">
                            <option value="public">Everyone at school</option>
                            <option value="friends" @selected(old('visibility') === 'friends')>Friends only</option>
                        </select>
                    </label>
                    @if(auth()->user()->role !== 'student')
                        @php $audience = \App\Models\Post::audienceOptions(); @endphp
                        <label class="flex items-center gap-2 px-2 text-sm font-semibold text-slate-600 dark:text-slate-300">
                            <input type="checkbox" name="is_announcement" value="1" data-announcement-toggle @checked(old('is_announcement')) class="rounded text-primary-500 dark:text-primary-400">
                            Pin as announcement
                        </label>
                        {{-- Who the announcement is for. Shown once "Pin as announcement" is ticked (feed.js). --}}
                        <div data-audience @class(['flex flex-wrap items-center gap-2 px-2 text-sm', 'hidden' => ! old('is_announcement')])>
                            <select name="audience_grade" aria-label="Announcement for" class="rounded-lg border-slate-200 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-800">
                                <option value="">Whole school</option>
                                @foreach($audience['grades'] as $grade)
                                    <option value="{{ $grade }}" @selected(old('audience_grade') === $grade)>{{ $grade }} only</option>
                                @endforeach
                            </select>
                            <select name="audience_section" aria-label="Section" class="rounded-lg border-slate-200 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-800">
                                <option value="">All sections</option>
                                @foreach($audience['sections'] as $section)
                                    <option value="{{ $section }}" @selected(old('audience_section') === $section)>Section {{ $section }}</option>
                                @endforeach
                            </select>
                            <select name="pin_days" aria-label="Keep it pinned at the top for" class="rounded-lg border-slate-200 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-800">
                                @foreach(\App\Models\Post::PIN_DAYS as $days => $label)
                                    <option value="{{ $days }}" @selected((int) old('pin_days', 7) === $days)>Pinned for {{ $label }}</option>
                                @endforeach
                                <option value="0" @selected(old('pin_days') === '0')>Not pinned</option>
                            </select>
                        </div>
                        {{-- Write it now, have it go out later (for example Monday at 7 AM). --}}
                        <label class="flex items-center gap-1.5 px-2 text-sm text-slate-600 dark:text-slate-300">
                            <span class="font-semibold">Post at</span>
                            <input type="datetime-local" name="publish_at" value="{{ old('publish_at') }}" min="{{ now()->format('Y-m-d\TH:i') }}" aria-label="Schedule for later (optional)" title="Leave empty to post now" data-schedule-input
                                   class="rounded-lg border-slate-200 py-1 text-sm dark:border-slate-700 dark:bg-slate-800">
                        </label>
                    @endif
                    <button type="submit" class="ml-auto rounded-xl bg-primary-500 px-5 py-2 text-sm font-semibold text-white hover:bg-primary-600">Post</button>
                </div>
            </form>
            @error('body')<p class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            @error('images.*')<p class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            @error('publish_at')<p class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror

            @if($scheduled->isNotEmpty())
                {{-- The viewer's posts waiting for their time. Nobody else sees them yet. --}}
                <section class="mt-4 rounded-2xl border border-sky-200 bg-sky-50/60 p-4 dark:border-sky-500/30 dark:bg-sky-500/5" data-scheduled-posts>
                    <h2 class="flex items-center gap-2 text-sm font-bold text-sky-900 dark:text-sky-200"><x-icon name="events" class="h-4 w-4" />Scheduled ({{ $scheduled->count() }})</h2>
                    <ul class="mt-2 space-y-2">
                        @foreach($scheduled as $post)
                            <li data-scheduled-item class="flex flex-wrap items-center gap-2 rounded-xl bg-white px-3 py-2 text-sm dark:bg-slate-900">
                                <span class="shrink-0 text-xs font-bold text-sky-800 dark:text-sky-300">{{ $post->publish_at->format('D, M j · g:i A') }}</span>
                                <a href="{{ route('posts.show', $post) }}" class="min-w-0 flex-1 truncate hover:underline">{{ $post->body ? Str::limit($post->body, 80) : 'Post with a link' }}</a>
                                @if($post->is_announcement)<span class="shrink-0 rounded-full bg-primary-50 px-2 py-0.5 text-[11px] font-bold text-primary-700 dark:bg-primary-500/15 dark:text-primary-200">Announcement</span>@endif
                                <form method="POST" action="{{ route('posts.publish-now', $post) }}" class="shrink-0">@csrf @method('PATCH')<button class="rounded-lg px-2 py-1 text-xs font-semibold text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-primary-500/10">Post now</button></form>
                                <button type="button" data-delete-post="{{ $post->id }}" class="shrink-0 rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10">Cancel</button>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <nav aria-label="Show posts from" class="-mx-3 mt-4 overflow-x-auto px-3 sm:mx-0 sm:px-0">
                <ul class="flex gap-2">
                    @foreach(\App\Http\Controllers\FeedController::FILTERS as $key => $label)
                        <li>
                            <a href="{{ route('dashboard', $key === 'all' ? [] : ['show' => $key]) }}" @if($filter === $key) aria-current="page" @endif
                               class="block whitespace-nowrap rounded-full px-3 py-1.5 sm:px-4 text-sm font-semibold {{ $filter === $key ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'bg-white text-slate-600 shadow-sm hover:bg-slate-100 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800' }}">{{ $label }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="mt-4 space-y-4" id="feed">
                @php
                    $cards = $pinned->map(fn ($post) => [$post, true])->concat($posts->getCollection()->map(fn ($post) => [$post, false]));
                    // Phones and tablets get the side column two posts in, on the first page only.
                    $showStrip = $posts->onFirstPage();
                @endphp
                @foreach($cards as [$post, $isPinned])
                    <x-post-card :post="$post" :pinned="$isPinned" />
                    @if($showStrip && $loop->iteration === 2)
                        @include('feed.partials.around-school')
                    @endif
                @endforeach
                @if($pinned->isEmpty() && $posts->isEmpty())
                    <div class="rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                        @switch($filter)
                            @case('announcements')
                                <x-empty-state icon="bell" title="No announcements yet">
                                    <x-slot:description>Announcements from teachers and the school office will show up here.</x-slot:description>
                                </x-empty-state>
                                @break
                            @case('friends')
                                <x-empty-state icon="friends" title="Nothing from your friends yet">
                                    <x-slot:description>When your friends post, you'll see it here.</x-slot:description>
                                    <a href="{{ route('friends.index') }}" class="rounded-xl bg-primary-500 px-4 py-2 text-sm font-semibold text-white">Find friends</a>
                                </x-empty-state>
                                @break
                            @case('groups')
                                <x-empty-state icon="groups" :title="$groupCount ? 'Nothing new in your groups' : 'You haven\'t joined any groups'">
                                    <x-slot:description>{{ $groupCount ? 'Posts from your clubs, classes and teams will show up here.' : 'Join a club, class or team to see its posts here.' }}</x-slot:description>
                                    <a href="{{ route('groups.index') }}" class="rounded-xl bg-primary-500 px-4 py-2 text-sm font-semibold text-white">{{ $groupCount ? 'Open groups' : 'Find groups' }}</a>
                                </x-empty-state>
                                @break
                            @default
                                <x-empty-state icon="home" title="Your feed is quiet">
                                    <x-slot:description>Be the first to share something, or join a group and add friends to see their posts here.</x-slot:description>
                                    <a href="{{ route('groups.index') }}" class="rounded-xl bg-primary-500 px-4 py-2 text-sm font-semibold text-white">Find groups</a>
                                    <a href="{{ route('friends.index') }}" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold dark:border-slate-700">Find friends</a>
                                </x-empty-state>
                        @endswitch
                    </div>
                @endif
                @if($showStrip && $cards->count() < 2)
                    @include('feed.partials.around-school')
                @endif
            </div>
            <div class="mt-6">{{ $posts->links() }}</div>
        </section>

        <aside class="hidden xl:block" aria-label="Around school">
            <div class="space-y-4">
                @include('feed.partials.wrap-up')
                @include('feed.partials.upcoming')
                @include('feed.partials.open-polls')
                @include('feed.partials.my-groups')
                @include('feed.partials.people')
            </div>
        </aside>
    </x-page>
</x-app-layout>
