<x-app-layout>
    <x-page width="narrow" title="Suggestion box" description="Ideas to make school, or this app, better.">
    <div class="mt-5 space-y-5">
        <section class="rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-teal-50 px-3 py-1 text-xs font-bold text-teal-800 dark:bg-teal-500/15 dark:text-teal-200">
                <x-icon name="lock" class="h-3.5 w-3.5" />Private suggestion
            </span>
            <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">Have an idea to make school or this app better? Other students won't see your name. Administrators can see who submitted a suggestion. They may reply to you here.</p>
            <form method="POST" action="{{ route('suggestions.store') }}" class="mt-5">
                @csrf
                <label for="suggestion-body" class="sr-only">Your suggestion</label>
                <textarea id="suggestion-body" name="body" required minlength="10" maxlength="5000" rows="5" placeholder="Share a suggestion..."
                          class="w-full rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800">{{ old('body') }}</textarea>
                <x-input-error :messages="$errors->get('body')" class="mt-1" />
                <div class="mt-3 flex items-center justify-between gap-3">
                    <p class="text-xs text-slate-500 dark:text-slate-400">At least 10 characters.</p>
                    <button class="rounded-xl bg-primary-500 px-5 py-2.5 text-sm font-bold text-white hover:bg-primary-600">Send suggestion</button>
                </div>
            </form>
        </section>

        @if($suggestions->isNotEmpty())
            <section class="rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900">
                <h2 class="font-bold">Your suggestions</h2>
                <ul class="mt-4 space-y-4">
                    @foreach($suggestions as $suggestion)
                        <li class="rounded-xl border border-slate-100 p-4 dark:border-slate-800">
                            <div class="flex items-center justify-between gap-3 text-xs">
                                <span class="text-slate-500 dark:text-slate-400">Sent {{ $suggestion->created_at->diffForHumans() }}</span>
                                <span class="rounded-full px-2.5 py-0.5 font-bold {{ match($suggestion->status) {
                                    'responded' => 'bg-emerald-50 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-200',
                                    'reviewed' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200',
                                    default => 'bg-amber-100 text-amber-900 dark:bg-amber-500/15 dark:text-amber-200',
                                } }}">{{ match($suggestion->status) { 'responded' => 'Replied', 'reviewed' => 'Read by the school', default => 'Waiting to be read' } }}</span>
                            </div>
                            <p class="mt-2 whitespace-pre-line break-words text-sm text-slate-700 dark:text-slate-200">{{ $suggestion->body }}</p>
                            @if($suggestion->response)
                                <div class="mt-3 rounded-xl border-l-4 border-primary-500 bg-primary-50 p-3 dark:bg-primary-500/10">
                                    <p class="text-xs font-semibold text-primary-800 dark:text-primary-200">Reply from {{ $suggestion->responder?->name ?? 'the school' }}</p>
                                    <p class="mt-1 whitespace-pre-line break-words text-sm text-slate-800 dark:text-slate-100">{{ $suggestion->response }}</p>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
    </x-page>
</x-app-layout>
