@php
    $badge = [
        'new' => 'bg-amber-100 text-amber-900 dark:bg-amber-500/15 dark:text-amber-200',
        'reviewed' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200',
        'responded' => 'bg-emerald-50 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-200',
    ];
    $tabs = \App\Models\Suggestion::STATUSES + ['all' => 'All'];
    $empty = [
        'new' => ['Nothing new in the suggestion box', 'New suggestions from students will appear here, oldest first.'],
        'reviewed' => ['No reviewed suggestions', 'Suggestions you mark as reviewed without replying are kept here.'],
        'responded' => ['No replies yet', 'Suggestions you have replied to are kept here.'],
        'all' => ['No suggestions yet', 'Students can send ideas from the Suggestions page.'],
    ][$status];
@endphp
<x-app-layout :title="'Manage suggestions'">
    <div class="mx-auto max-w-5xl">
        <span class="text-xs font-bold text-primary-700 dark:text-primary-300">ADMINISTRATION</span>
        <h1 class="mt-1 text-2xl font-bold">Suggestions</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Ideas from the suggestion box. Only administrators can see who sent them. A reply is shown to the student and sent to their notifications.</p>

        <nav class="mt-5 flex flex-wrap gap-2 text-sm" aria-label="Filter suggestions">
            @foreach($tabs as $value => $label)
                @php($count = $value === 'all' ? $counts->sum() : $counts->get($value, 0))
                <a href="{{ route('admin.suggestions', ['status' => $value]) }}" @if($status === $value) aria-current="page" @endif
                   class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-semibold {{ $status === $value ? 'bg-primary-500 text-white' : 'bg-white text-slate-600 hover:bg-slate-100 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                    {{ $label }}<span class="text-xs {{ $status === $value ? 'text-white/80' : 'text-slate-500 dark:text-slate-400' }}">{{ $count }}</span>
                </a>
            @endforeach
        </nav>

        <div class="mt-5 space-y-3">
            @forelse($suggestions as $suggestion)
                <article class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900" data-suggestion="{{ $suggestion->id }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <x-avatar :user="$suggestion->author" size="sm" />
                            <div class="min-w-0">
                                <x-user-link :user="$suggestion->author" class="block truncate text-sm font-semibold hover:underline" />
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    @if($suggestion->author->grade || $suggestion->author->section){{ collect([$suggestion->author->grade, $suggestion->author->section])->filter()->join(' · ') }} · @endif
                                    <time datetime="{{ $suggestion->created_at->toIso8601String() }}" title="{{ $suggestion->created_at->format('M j, Y g:i A') }}">{{ $suggestion->created_at->diffForHumans() }}</time>
                                </p>
                            </div>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $badge[$suggestion->status] ?? $badge['reviewed'] }}">{{ $suggestion->statusLabel() }}</span>
                    </div>

                    <p class="mt-3 whitespace-pre-line break-words text-sm leading-6 text-slate-800 dark:text-slate-100">{{ $suggestion->body }}</p>

                    @if($suggestion->response)
                        <div class="mt-4 rounded-xl border-l-4 border-primary-500 bg-primary-50 p-3 dark:bg-primary-500/10">
                            <p class="text-xs font-semibold text-primary-800 dark:text-primary-200">
                                Reply from {{ $suggestion->responder?->name ?? 'an administrator' }} · {{ $suggestion->responded_at?->diffForHumans() }}
                            </p>
                            <p class="mt-1 whitespace-pre-line break-words text-sm text-slate-800 dark:text-slate-100">{{ $suggestion->response }}</p>
                        </div>
                    @endif

                    <div class="mt-4 flex flex-wrap items-start gap-2">
                        @unless($suggestion->response)
                            <form method="POST" action="{{ route('admin.suggestions.update', $suggestion) }}">
                                @csrf @method('PATCH')
                                @if($suggestion->status === 'new')
                                    <input type="hidden" name="status" value="reviewed">
                                    <button class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Mark reviewed</button>
                                @else
                                    <input type="hidden" name="status" value="new">
                                    <button class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Move back to New</button>
                                @endif
                            </form>
                        @endunless
                        @unless($suggestion->author->isDeletedPlaceholder())
                            <button type="button" data-toggle-target="#reply-{{ $suggestion->id }}" class="rounded-lg bg-primary-500 px-3 py-2 text-xs font-bold text-white hover:bg-primary-600">
                                {{ $suggestion->response ? 'Edit reply' : 'Reply' }}
                            </button>
                        @endunless
                    </div>

                    @unless($suggestion->author->isDeletedPlaceholder())
                        <form id="reply-{{ $suggestion->id }}" method="POST" action="{{ route('admin.suggestions.update', $suggestion) }}" class="{{ $errors->any() && old('suggestion_id') == $suggestion->id ? '' : 'hidden' }} mt-3">
                            @csrf @method('PATCH')
                            <input type="hidden" name="suggestion_id" value="{{ $suggestion->id }}">
                            <label for="response-{{ $suggestion->id }}" class="sr-only">Reply to this suggestion</label>
                            <textarea id="response-{{ $suggestion->id }}" name="response" rows="3" required minlength="2" maxlength="2000" placeholder="Thank them, say what will happen next, or explain why not."
                                      class="w-full rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800">{{ old('suggestion_id') == $suggestion->id ? old('response') : $suggestion->response }}</textarea>
                            @if(old('suggestion_id') == $suggestion->id)
                                <x-input-error :messages="$errors->get('response')" class="mt-1" />
                            @endif
                            <div class="mt-2 flex items-center justify-between gap-3">
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $suggestion->author->name }} will get a notification.</p>
                                <button class="rounded-lg bg-primary-500 px-4 py-2 text-xs font-bold text-white hover:bg-primary-600">Send reply</button>
                            </div>
                        </form>
                    @endunless
                </article>
            @empty
                <div class="rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                    <x-empty-state icon="suggestions" :title="$empty[0]">
                        <x-slot:description>{{ $empty[1] }}</x-slot:description>
                    </x-empty-state>
                </div>
            @endforelse
        </div>

        <div class="mt-5">{{ $suggestions->links() }}</div>
    </div>
</x-app-layout>
