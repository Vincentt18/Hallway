<x-app-layout>
    <div class="grid gap-6 lg:grid-cols-[220px_minmax(0,620px)_280px]">
        <aside class="hidden lg:block">
            <div class="sticky top-20 space-y-2 rounded-2xl bg-white p-3 shadow-sm dark:bg-slate-900">
                @foreach ([['Home','⌂',route('dashboard')],['Friends','♙',route('friends.index')],['Groups','◫',route('groups.index')],['Events','□',route('events.index')],['Messages','◌',route('messages.index')]] as $item)
                    <a href="{{ $item[2] }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800"><span class="text-lg">{{ $item[1] }}</span>{{ $item[0] }}</a>
                @endforeach
            </div>
        </aside>
        <section class="min-w-0">
            <form method="POST" action="{{ route('posts.store') }}" enctype="multipart/form-data" class="rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900" data-post-form>
                @csrf
                <div class="flex gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-primary-100 text-sm font-bold text-primary-700">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    <textarea name="body" aria-label="Write a post" rows="3" maxlength="5000" required placeholder="Share something with your school..." class="w-full resize-none rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800"></textarea>
                </div>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3 dark:border-slate-800">
                    <label class="cursor-pointer rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800 focus-within:ring-2 focus-within:ring-primary-500">
                        Photos
                        <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple max="4" class="sr-only">
                    </label>
                    <select name="visibility" aria-label="Who can see this post" class="rounded-lg border-slate-200 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                        <option value="public">School</option>
                        <option value="friends">Friends</option>
                    </select>
                    @if(auth()->user()->role !== 'student')
                        <label class="flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
                            <input type="checkbox" name="is_announcement" value="1" class="rounded text-primary-500">
                            Pin official announcement
                        </label>
                    @endif
                    <button type="submit" class="rounded-xl bg-primary-500 px-5 py-2 text-sm font-semibold text-white">Post</button>
                </div>
            </form>
            @error('body')<p class="mt-2 text-sm text-rose-600">{{ $message }}</p>@enderror

            <div class="mt-4 space-y-4" id="feed">
                @foreach($pinned as $post)
                    <x-post-card :post="$post" pinned />
                @endforeach
                @foreach($posts as $post)
                    <x-post-card :post="$post" />
                @endforeach
            </div>
            <div class="mt-6">{{ $posts->links() }}</div>
        </section>
        <aside class="hidden lg:block">
            <div class="sticky top-20 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                <h2 class="font-bold">Upcoming</h2>
                <p class="mt-3 text-sm text-slate-500">No upcoming events yet.</p>
            </div>
        </aside>
    </div>
</x-app-layout>
