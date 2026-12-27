{{-- One post on its own page, with every comment. Notifications about a post lead here. --}}
<x-app-layout :title="'Post by '.$post->author->name">
    <x-page width="narrow" :back="route('dashboard')" back-history>
        @if($post->group)
            <p class="mb-3 flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                <x-group-tile :group="$post->group" size="sm" />
                <span>Posted in <a href="{{ route('groups.show', $post->group) }}" class="font-semibold hover:underline">{{ $post->group->name }}</a></span>
            </p>
        @endif
        <div id="comments" data-post-page="{{ route('dashboard') }}" class="scroll-mt-24">
            <x-post-card :post="$post" />
        </div>
    </x-page>
</x-app-layout>
