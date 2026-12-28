<x-app-layout>
    <x-page title="Posts" description="Every post on the site, newest first. Open one to see it in context.">
        <div class="mt-5 space-y-3">
            @forelse($posts as $post)
                <article class="flex items-start justify-between gap-4 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                    <div class="min-w-0">
                        <p class="text-sm"><span class="font-semibold">{{ $post->author->name }}</span>
                            <span class="text-slate-500 dark:text-slate-400">· {{ $post->created_at->diffForHumans() }}@if($post->group) · in {{ $post->group->name }}@endif</span>@if($post->isHidden())<span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-800 dark:bg-amber-500/20 dark:text-amber-200">Hidden after reports</span>@endif @if($post->isScheduled())<span class="ml-1 rounded-full bg-sky-100 px-2 py-0.5 text-[11px] font-bold text-sky-800 dark:bg-sky-500/20 dark:text-sky-200">Scheduled for {{ $post->publish_at->format('M j, g:i A') }}</span>@endif</p>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ Str::limit($post->body, 220) ?: '(photo only)' }}</p>
                        <a href="{{ route('posts.show', $post) }}" class="mt-2 inline-block text-xs font-semibold text-primary-700 hover:underline dark:text-primary-300">Open post</a>
                    </div>
                    <form method="POST" action="{{ route('admin.posts.delete',$post) }}" data-confirm="Delete this post?">
                        @csrf @method('DELETE')
                        <button class="rounded-lg px-3 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-slate-800">Delete</button>
                    </form>
                </article>
            @empty
                <div class="rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                    <x-empty-state icon="posts" title="No posts yet" />
                </div>
            @endforelse
        </div>
        @if($posts->hasPages())<div class="mt-6">{{ $posts->links() }}</div>@endif
    </x-page>
</x-app-layout>
