@php($input = 'w-full rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800')
<x-app-layout>
    <x-page width="narrow" title="Polls" description="Quick questions from teachers. Open polls are at the top.">
        @if(in_array(auth()->user()->role,['teacher','admin']))
            <form method="POST" action="{{ route('polls.store') }}" class="mt-5 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                @csrf
                <label for="new-poll-question" class="sr-only">Poll question</label>
                <input id="new-poll-question" name="question" required maxlength="255" placeholder="Poll question" class="{{ $input }}">
                <label for="new-poll-options" class="sr-only">Options, one per line</label>
                <textarea id="new-poll-options" name="options" required rows="4" placeholder="One option per line (minimum 2)" class="mt-3 {{ $input }}"></textarea>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <label for="new-poll-closes" class="text-sm text-slate-600 dark:text-slate-300">Closes <span class="text-slate-500 dark:text-slate-400">(optional)</span></label>
                    <input id="new-poll-closes" type="datetime-local" name="closes_at" class="rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800">
                    <button class="ml-auto rounded-xl bg-primary-500 px-4 py-2 text-sm font-bold text-white hover:bg-primary-600">Create poll</button>
                </div>
            </form>
        @endif
        <x-list-search class="mt-5" :action="route('polls.index')" :value="$search" label="Search polls" placeholder="Search questions and answers" />
        <div class="mt-5 space-y-4">
            @php($lastSection = null)
            @forelse($polls as $poll)
                @php($selected=$votes->get($poll->id))
                @php($total=max(1,$poll->votes_count))
                @php($closed=$poll->isClosed())
                @php($canManage=$poll->canBeManagedBy(auth()->user()))
                @php($leading=$poll->votes_count ? $poll->options->max('votes_count') : null)
                @if($lastSection !== ($section = $closed ? 'Closed' : 'Open'))
                    <h2 @class(['text-sm font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300', 'pt-3' => $lastSection !== null])>{{ $section === 'Open' ? 'Open polls' : 'Closed polls' }}</h2>
                    @php($lastSection = $section)
                @endif
                <article id="poll-{{ $poll->id }}" class="scroll-mt-24 rounded-2xl bg-white p-5 shadow-sm target:ring-2 target:ring-primary-500 dark:bg-slate-900" data-poll="{{ $poll->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="font-bold">{{ $poll->question }}</h3>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                Asked by {{ $poll->creator->name }} ·
                                @if($closed && $poll->votes_count === 0)
                                    <span class="font-semibold text-slate-700 dark:text-slate-200">Closed · nobody voted</span>
                                @else
                                    {{ $poll->votes_count }} {{ Str::plural('vote', $poll->votes_count) }} ·
                                    @if($closed)
                                        <span class="font-semibold text-slate-700 dark:text-slate-200">Closed</span>
                                    @elseif($poll->closes_at)
                                        <time datetime="{{ $poll->closes_at->toIso8601String() }}" title="{{ $poll->closes_at->format('M j, g:i A') }}" class="font-semibold text-primary-700 dark:text-primary-300">Closes in {{ $poll->closes_at->diffForHumans(null, true) }}</time>
                                    @else
                                        Open
                                    @endif
                                @endif
                            </p>
                        </div>
                        @if($canManage)
                            <div class="relative shrink-0" x-data="dropdown" @click.outside="close" @keydown.escape="close">
                                <button type="button" x-on:click="toggle" class="grid h-8 w-8 place-items-center rounded-full text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800" aria-label="Poll options" aria-haspopup="menu">
                                    <x-icon name="more" class="h-5 w-5" />
                                </button>
                                <div x-show="open" x-cloak role="menu" class="absolute right-0 z-10 mt-1 w-44 rounded-xl border border-slate-100 bg-white p-1 shadow-lg dark:border-slate-800 dark:bg-slate-900">
                                    <button type="button" role="menuitem" x-on:click="close" data-toggle-target="#poll-edit-{{ $poll->id }}" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm hover:bg-slate-100 dark:hover:bg-slate-800"><x-icon name="edit" class="h-4 w-4" />Edit poll</button>
                                    @unless($closed)
                                        <form method="POST" action="{{ route('polls.close', $poll) }}" data-confirm="Close this poll now? Nobody will be able to vote after this.">
                                            @csrf
                                            <button role="menuitem" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm hover:bg-slate-100 dark:hover:bg-slate-800"><x-icon name="lock" class="h-4 w-4" />Close now</button>
                                        </form>
                                    @endunless
                                    <form method="POST" action="{{ route('polls.destroy', $poll) }}" data-confirm="Delete this poll and its votes?">
                                        @csrf @method('DELETE')
                                        <button role="menuitem" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-slate-800"><x-icon name="trash" class="h-4 w-4" />Delete poll</button>
                                    </form>
                                </div>
                            </div>
                        @endif
                    </div>

                    @if($canManage)
                        <form id="poll-edit-{{ $poll->id }}" method="POST" action="{{ route('polls.update', $poll) }}" class="hidden mt-4 space-y-3 rounded-xl bg-slate-50 p-4 dark:bg-slate-800/60">
                            @csrf @method('PATCH')
                            <div>
                                <label for="poll-question-{{ $poll->id }}" class="text-sm font-semibold">Question</label>
                                <input id="poll-question-{{ $poll->id }}" name="question" required maxlength="255" value="{{ $poll->question }}" class="mt-1 {{ $input }}">
                            </div>
                            @if($poll->votes_count === 0)
                                <div>
                                    <label for="poll-options-{{ $poll->id }}" class="text-sm font-semibold">Options, one per line</label>
                                    <textarea id="poll-options-{{ $poll->id }}" name="options" rows="4" class="mt-1 {{ $input }}">{{ $poll->options->pluck('label')->join("\n") }}</textarea>
                                </div>
                            @else
                                <p class="text-xs text-slate-500 dark:text-slate-400">The options can't change now that people have voted.</p>
                            @endif
                            <div>
                                <label for="poll-closes-{{ $poll->id }}" class="text-sm font-semibold">Closes <span class="font-normal text-slate-500 dark:text-slate-400">(leave empty to keep it open)</span></label>
                                <input id="poll-closes-{{ $poll->id }}" type="datetime-local" name="closes_at" value="{{ $poll->closes_at?->format('Y-m-d\TH:i') }}" class="mt-1 rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800">
                            </div>
                            <div class="flex justify-end gap-2">
                                <button type="button" data-toggle-target="#poll-edit-{{ $poll->id }}" class="rounded-xl px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700">Cancel</button>
                                <button class="rounded-xl bg-primary-500 px-4 py-2 text-sm font-bold text-white hover:bg-primary-600">Save poll</button>
                            </div>
                        </form>
                    @endif

                    @if($closed && $poll->votes_count === 0)
                        {{-- No results to show, so just the choices that were offered. --}}
                        <ul class="mt-4 flex flex-wrap gap-2">
                            @foreach($poll->options as $option)
                                <li class="rounded-full bg-slate-100 px-3 py-1 text-sm text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ $option->label }}</li>
                            @endforeach
                        </ul>
                    @else
                    @if(! $closed && ! $selected)
                        <p class="mt-3 text-xs text-slate-600 dark:text-slate-300">Tap an option to vote. You can vote once.</p>
                    @endif
                    <div class="mt-4 space-y-3">
                        @foreach($poll->options as $option)
                            @php($count=$option->votes_count)
                            @php($percent=round($count/$total*100))
                            <button type="button" data-poll-option="{{ $option->id }}" {{ $selected || $closed ? 'disabled' : '' }} class="w-full text-left disabled:cursor-default">
                                <span class="flex justify-between text-sm"><span @class(['font-semibold' => $closed && $leading && $option->votes_count === $leading])>{{ $option->label }}@if($selected === $option->id) <span class="text-xs font-semibold text-primary-700 dark:text-primary-300">· Your vote</span>@endif @if($closed && $leading && $option->votes_count === $leading)<span class="text-xs font-semibold text-emerald-700 dark:text-emerald-300">· Most votes</span>@endif</span><span data-poll-percent>{{ $percent }}%</span></span>
                                <span class="mt-2 block h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"><span data-poll-bar class="block h-full rounded-full bg-primary-500" data-percent="{{ $percent }}"></span></span>
                            </button>
                        @endforeach
                    </div>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                    @if($search !== '')
                    <x-empty-state icon="search" :title="'No polls match “'.$search.'”'">
                        <x-slot:description>Try another word from the question or one of its answers.</x-slot:description>
                    </x-empty-state>
                    @else
                    <x-empty-state icon="polls" title="No polls yet">
                        <x-slot:description>{{ in_array(auth()->user()->role, ['teacher', 'admin']) ? 'Ask your school a question with the form above.' : 'When teachers ask the school a question, you can vote here.' }}</x-slot:description>
                    </x-empty-state>
                    @endif
                </div>
            @endforelse
        </div>
        <div class="mt-5">{{ $polls->links() }}</div>
    </x-page>
</x-app-layout>
