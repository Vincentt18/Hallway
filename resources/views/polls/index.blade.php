<x-app-layout>
    <div class="mx-auto max-w-3xl">
        <h1 class="text-2xl font-bold">Polls</h1>
        @if(in_array(auth()->user()->role,['teacher','admin']))
            <form method="POST" action="{{ route('polls.store') }}" class="mt-5 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                @csrf
                <input name="question" required maxlength="255" placeholder="Poll question" class="w-full rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800">
                <textarea name="options" required rows="4" placeholder="One option per line (minimum 2)" class="mt-3 w-full rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800"></textarea>
                <input type="datetime-local" name="closes_at" class="mt-3 rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800">
                <button class="ml-3 rounded-xl bg-primary-500 px-4 py-2 text-sm font-bold text-white">Create poll</button>
            </form>
        @endif
        <div class="mt-5 space-y-4">
            @forelse($polls as $poll)
                @php($selected=$votes->get($poll->id))
                @php($total=max(1,$poll->votes_count))
                <article class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900" data-poll="{{ $poll->id }}">
                    <h2 class="font-bold">{{ $poll->question }}</h2>
                    <div class="mt-4 space-y-3">
                        @foreach($poll->options as $option)
                            @php($count=$option->votes_count)
                            @php($percent=round($count/$total*100))
                            <button type="button" data-poll-option="{{ $option->id }}" {{ $selected ? 'disabled' : '' }} class="w-full text-left">
                                <span class="flex justify-between text-sm"><span>{{ $option->label }}</span><span data-poll-percent>{{ $percent }}%</span></span>
                                <span class="mt-2 block h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"><span data-poll-bar class="block h-full rounded-full bg-primary-500" data-percent="{{ $percent }}"></span></span>
                            </button>
                        @endforeach
                    </div>
                </article>
            @empty
                <div class="rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                    <x-empty-state icon="polls" title="No polls yet">
                        <x-slot:description>{{ in_array(auth()->user()->role, ['teacher', 'admin']) ? 'Ask your school a question with the form above.' : 'When teachers ask the school a question, you can vote here.' }}</x-slot:description>
                    </x-empty-state>
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
