{{-- Open polls this user hasn't answered; polls.js handles the votes, as on the Polls page. --}}
@if($openPolls->isNotEmpty())
    <section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
        <div class="flex items-center justify-between">
            <h2 class="font-bold">Open polls</h2>
            <a href="{{ route('polls.index') }}" class="text-xs font-semibold text-primary-700 hover:underline dark:text-primary-300">All polls</a>
        </div>
        @foreach($openPolls as $poll)
            @php($total = max(1, $poll->votes_count))
            @php($showResults = $poll->resultsVisibleTo(auth()->user()))
            <div class="mt-4" data-poll="{{ $poll->id }}">
                <p class="text-sm font-semibold">@if($poll->isQuiz())<span class="mr-1 rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800 dark:bg-amber-500/20 dark:text-amber-200">Quiz</span>@endif{{ $poll->question }}</p>
                <div class="mt-2 space-y-2">
                    @foreach($poll->options as $option)
                        @php($percent = round($option->votes_count / $total * 100))
                        <button type="button" data-poll-option="{{ $option->id }}" class="block w-full rounded-lg border border-slate-200 px-3 py-2 text-left hover:border-primary-500 disabled:cursor-default disabled:hover:border-slate-200 dark:border-slate-700 dark:disabled:hover:border-slate-700">
                            <span class="flex justify-between gap-2 text-xs"><span class="font-semibold">{{ $option->label }}<span data-poll-mine class="hidden font-semibold text-primary-700 dark:text-primary-300"> · Your answer</span></span>@if($showResults)<span data-poll-percent class="text-slate-500 dark:text-slate-400">{{ $percent }}%</span>@endif</span>
                            @if($showResults)
                                <span class="mt-1.5 block h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"><span data-poll-bar class="block h-full rounded-full bg-primary-500" data-percent="{{ $percent }}"></span></span>
                            @endif
                        </button>
                    @endforeach
                </div>
                <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">{{ $poll->votes_count }} {{ Str::plural('vote', $poll->votes_count) }}@if($poll->closes_at) · Closes {{ $poll->closes_at->format('M j') }}@endif</p>
            </div>
        @endforeach
    </section>
@endif
