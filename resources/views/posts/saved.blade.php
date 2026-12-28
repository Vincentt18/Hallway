{{-- Posts the viewer bookmarked with the Save button, newest saved first. --}}
<x-app-layout :title="'Saved posts'">
    <x-page width="narrow" title="Saved posts" description="Posts you saved for later. Only you can see this list. Tap Saved on a post to take it off.">
        <div class="mt-5 space-y-4" data-saved-posts>
            @forelse($posts as $post)
                <x-post-card :post="$post" />
            @empty
                <div class="rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                    <x-empty-state icon="bookmark" title="Nothing saved yet">
                        <x-slot:description>Tap Save on any post to keep it here, like a class announcement or a useful link.</x-slot:description>
                        <a href="{{ route('dashboard') }}" class="rounded-xl bg-primary-500 px-4 py-2 text-sm font-semibold text-white">Go to the feed</a>
                    </x-empty-state>
                </div>
            @endforelse
        </div>
        @if($posts->hasPages())<div class="mt-6">{{ $posts->links() }}</div>@endif
    </x-page>
</x-app-layout>
