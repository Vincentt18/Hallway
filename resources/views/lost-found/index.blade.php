@php
    $chip = [
        'lost' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
        'found' => 'bg-teal-50 text-teal-700 dark:bg-teal-500/15 dark:text-teal-300',
        'claimed' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200',
    ];
@endphp
<x-app-layout>
    <x-page title="Lost & Found" description="Lost something, or found something that isn't yours? Post it here, and mark it as claimed once it's back with its owner.">
        <x-slot:actions>
            <button type="button" data-toggle-target="[data-lost-form]" class="inline-flex items-center gap-2 rounded-xl bg-primary-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-600"><x-icon name="plus" class="h-4 w-4" />Post item</button>
        </x-slot:actions>

        {{-- Opens again by itself if the last attempt had a mistake in it. --}}
        <form data-lost-form method="POST" action="{{ route('lost-found.store') }}" enctype="multipart/form-data" class="mt-5 {{ $errors->any() ? '' : 'hidden' }} rounded-2xl bg-white p-5 shadow-sm sm:p-6 dark:bg-slate-900">
            @csrf
            <h2 class="mb-4 text-lg font-bold">Post an item</h2>
            @include('lost-found.partials.form', ['item' => null])
            <div class="mt-5 flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                <button type="button" data-toggle-target="[data-lost-form]" class="rounded-xl px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Cancel</button>
                <button class="rounded-xl bg-primary-500 px-5 py-2 text-sm font-bold text-white hover:bg-primary-600">Post item</button>
            </div>
        </form>

        <x-list-search class="mt-5" :action="route('lost-found.index')" :value="$search" :keep="['status' => $filter === 'all' ? null : $filter]"
            label="Search Lost & Found" placeholder="Search items, descriptions and places" />

        <nav class="mt-4 flex gap-2 overflow-x-auto pb-1" aria-label="Show items">
            @foreach(\App\Http\Controllers\LostFoundController::FILTERS as $key => $label)
                <a href="{{ route('lost-found.index', array_filter(['status' => $key === 'all' ? null : $key, 'q' => $search])) }}" @if($filter === $key) aria-current="page" @endif
                   class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold {{ $filter === $key ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'bg-white text-slate-700 hover:bg-slate-100 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800' }}">
                    {{ $label }} <span class="{{ $filter === $key ? 'opacity-80' : 'text-slate-500 dark:text-slate-400' }}">{{ $counts[$key] ?? 0 }}</span>
                </a>
            @endforeach
        </nav>

        <div class="mt-4 grid items-start gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse($items as $item)
                @php($canManage = $item->canBeManagedBy(auth()->user()))
                <article id="item-{{ $item->id }}" class="flex scroll-mt-24 flex-col overflow-hidden rounded-2xl bg-white shadow-sm target:ring-2 target:ring-primary-500 dark:bg-slate-900" data-lost-item="{{ $item->id }}">
                    @if($item->photo)
                        <img src="{{ \App\Support\Media::url($item->photo) }}" alt="Photo of {{ $item->title }}" class="h-44 w-full object-cover {{ $item->isClaimed() ? 'opacity-60' : '' }}">
                    @else
                        <div class="grid h-24 place-items-center bg-slate-50 text-slate-400 dark:bg-slate-800/60 dark:text-slate-500" aria-hidden="true"><x-icon name="lost-found" class="h-8 w-8" /></div>
                    @endif
                    <div class="flex flex-1 flex-col p-4">
                        <div class="flex items-start justify-between gap-2">
                            <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $chip[$item->status] }}">{{ $item->isClaimed() ? 'Claimed' : ucfirst($item->status) }}</span>
                            @if($canManage)
                                <div class="relative" x-data="dropdown" @click.outside="close" @keydown.escape="close">
                                    <button type="button" x-on:click="toggle" class="grid h-8 w-8 place-items-center rounded-full text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800" aria-label="Options for {{ $item->title }}" aria-haspopup="menu">
                                        <x-icon name="more" class="h-5 w-5" />
                                    </button>
                                    <div x-show="open" x-cloak role="menu" class="absolute right-0 z-10 mt-1 w-44 rounded-xl border border-slate-100 bg-white p-1 shadow-lg dark:border-slate-800 dark:bg-slate-900">
                                        <a role="menuitem" href="{{ route('lost-found.edit', $item) }}" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm hover:bg-slate-100 dark:hover:bg-slate-800"><x-icon name="edit" class="h-4 w-4" />Edit</a>
                                        <form method="POST" action="{{ route('lost-found.destroy', $item) }}" data-confirm="Delete {{ $item->title }}? It will disappear from Lost & Found.">
                                            @csrf @method('DELETE')
                                            <button role="menuitem" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-slate-800"><x-icon name="trash" class="h-4 w-4" />Delete</button>
                                        </form>
                                    </div>
                                </div>
                            @endif
                        </div>
                        <h2 class="mt-3 font-bold">{{ $item->title }}</h2>
                        <p class="mt-1 line-clamp-4 whitespace-pre-line text-sm text-slate-600 dark:text-slate-300">{{ $item->description }}</p>

                        <dl class="mt-3 space-y-1 text-xs text-slate-600 dark:text-slate-300">
                            @if($item->location)
                                <div class="flex items-center gap-1.5"><dt><x-icon name="pin" class="h-3.5 w-3.5" /><span class="sr-only">Where</span></dt><dd>{{ $item->location }}</dd></div>
                            @endif
                            @if($item->happened_on)
                                <div class="flex items-center gap-1.5"><dt><x-icon name="events" class="h-3.5 w-3.5" /><span class="sr-only">When</span></dt><dd>{{ ['lost' => 'Lost', 'found' => 'Found', 'claimed' => 'Reported'][$item->status] }} {{ $item->happened_on->isToday() ? 'today' : ($item->happened_on->isYesterday() ? 'yesterday' : 'on '.$item->happened_on->format('M j')) }}</dd></div>
                            @endif
                            @if($item->isClaimed() && $item->claimed_at)
                                <div class="flex items-center gap-1.5"><dt><x-icon name="lock" class="h-3.5 w-3.5" /><span class="sr-only">Claimed</span></dt><dd>Back with its owner {{ $item->claimed_at->diffForHumans() }}</dd></div>
                            @endif
                        </dl>

                        <div class="mt-4 flex items-center gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                            <x-avatar :user="$item->user" size="xs" />
                            <p class="min-w-0 flex-1 truncate text-xs text-slate-500 dark:text-slate-400">
                                {{ $item->user_id === auth()->id() ? 'You' : $item->user->name }} · {{ $item->created_at->diffForHumans() }}
                            </p>
                            <x-report-button type="lost_found" :id="$item->id" :owner="$item->user_id" class="shrink-0" />
                        </div>

                        @if($canManage)
                            <form method="POST" action="{{ route('lost-found.status', $item) }}" class="mt-3">
                                @csrf @method('PATCH')
                                @if($item->isClaimed())
                                    <input type="hidden" name="status" value="found">
                                    <button class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Put back on the list</button>
                                @else
                                    <input type="hidden" name="status" value="claimed">
                                    <button class="w-full rounded-xl bg-emerald-600 px-3 py-2 text-sm font-bold text-white hover:bg-emerald-700">Mark as claimed</button>
                                @endif
                            </form>
                        @elseif(! $item->isClaimed() && $item->user->exists && $item->user->canBeMessagedBy(auth()->user()))
                            {{-- Opens a chat with whoever posted it. --}}
                            <x-message-button :user="$item->user" :label="$item->status === 'found' ? 'This is mine' : 'I found it'"
                                class="mt-3 w-full justify-center rounded-xl bg-primary-500 py-2 text-sm text-white hover:bg-primary-600" />
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-2xl bg-white shadow-sm sm:col-span-2 lg:col-span-3 dark:bg-slate-900">
                    @if($search !== '')
                        <x-empty-state icon="search" :title="'Nothing matches “'.$search.'”'">
                            <x-slot:description>Try another word, or check the other tabs: claimed items are listed separately.</x-slot:description>
                        </x-empty-state>
                    @elseif($filter === 'all')
                        <x-empty-state icon="lost-found" title="Nothing lost or found right now">
                            <x-slot:description>Lost something, or found something that isn't yours? Post it so its owner can find it.</x-slot:description>
                            <button type="button" data-toggle-target="[data-lost-form]" class="rounded-xl bg-primary-500 px-4 py-2 text-sm font-semibold text-white">Post an item</button>
                        </x-empty-state>
                    @else
                        <x-empty-state icon="lost-found" :title="'No '.strtolower(\App\Http\Controllers\LostFoundController::FILTERS[$filter]).' items'">
                            <x-slot:description>{{ $filter === 'claimed' ? 'Items marked as back with their owner show up here.' : 'Nothing here right now.' }}</x-slot:description>
                        </x-empty-state>
                    @endif
                </div>
            @endforelse
        </div>
        @if($items->hasPages())<div class="mt-6">{{ $items->links() }}</div>@endif
    </x-page>
</x-app-layout>
