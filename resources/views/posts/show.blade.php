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
        @if(\App\Support\AnnouncementViews::visibleTo($post, auth()->user()) && ! $post->isScheduled())
            {{-- Read receipts: only the author and administrators see this. --}}
            <section id="seen" class="mt-4 scroll-mt-24 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900" data-not-seen>
                <h2 class="font-bold">Not seen yet @if($notSeen->isNotEmpty())<span class="text-sm font-normal text-slate-500 dark:text-slate-400">({{ $notSeen->count() }}{{ $notSeen->count() >= 100 ? '+' : '' }})</span>@endif</h2>
                @if($notSeen->isEmpty())
                    <p class="mt-1 text-sm text-emerald-700 dark:text-emerald-300">Every student it's meant for has seen it.</p>
                @else
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Students it's meant for who haven't opened a page showing it. Only you{{ auth()->user()->isAdmin() ? ' and other administrators' : ' and administrators' }} can see this list.</p>
                    <ul class="mt-3 grid gap-x-4 gap-y-1 text-sm sm:grid-cols-2">
                        @foreach($notSeen as $student)
                            <li class="truncate">{{ $student->name }} <span class="text-xs text-slate-500 dark:text-slate-400">{{ trim($student->grade.' '.$student->section) }}</span></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif
    </x-page>
</x-app-layout>
