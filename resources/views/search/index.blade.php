<x-app-layout>
    <div class="mx-auto max-w-4xl">
        <form action="{{ route('search') }}" method="GET" class="flex gap-2">
            <input type="search" name="q" value="{{ $query }}" placeholder="Search students, groups, posts, and events" class="flex-1 rounded-xl border-slate-200 dark:border-slate-700 dark:bg-slate-900">
            <button class="rounded-xl bg-primary-500 px-5 text-sm font-bold text-white">Search</button>
        </form>
        @if($query !== '')
            <div class="mt-6 space-y-6">
                <section><h2 class="font-bold">People</h2><div class="mt-3 grid gap-2 sm:grid-cols-2">@foreach($users as $user)<a href="{{ route('profile.show',$user) }}" class="flex items-center gap-3 rounded-xl bg-white p-4 text-sm font-semibold shadow-sm dark:bg-slate-900"><x-avatar :user="$user" size="sm" /><span class="truncate">{{ $user->name }}</span></a>@endforeach</div></section>
                <section><h2 class="font-bold">Groups</h2><div class="mt-3 grid gap-2 sm:grid-cols-2">@foreach($groups as $group)<div class="rounded-xl bg-white p-4 text-sm font-semibold shadow-sm dark:bg-slate-900">{{ $group->name }}</div>@endforeach</div></section>
                <section><h2 class="font-bold">Posts</h2><div class="mt-3 space-y-2">@foreach($posts as $post)<div class="rounded-xl bg-white p-4 text-sm shadow-sm dark:bg-slate-900">{{ Str::limit($post->body, 180) }}</div>@endforeach</div></section>
                <section><h2 class="font-bold">Events</h2><div class="mt-3 grid gap-2 sm:grid-cols-2">@foreach($events as $event)<div class="rounded-xl bg-white p-4 text-sm font-semibold shadow-sm dark:bg-slate-900">{{ $event->title }}</div>@endforeach</div></section>
            </div>
        @endif
    </div>
</x-app-layout>
