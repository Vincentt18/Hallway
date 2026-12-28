<x-app-layout :title="'Ask a teacher'">
    <x-page title="Ask a teacher" description="Ask any teacher a question, without your name if you like. Answers are shared here so everyone can learn from them.">

        {{-- Teachers: questions waiting for their answer --}}
        @if(auth()->user()->isTeacher())
            <section class="mt-5 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900" data-question-inbox>
                <h2 class="font-bold">Waiting for your answer @if($inbox->isNotEmpty())<span class="ml-1 rounded-full bg-rose-500 px-2 py-0.5 text-xs text-white">{{ $inbox->count() }}</span>@endif</h2>
                @forelse($inbox as $question)
                    <article id="question-{{ $question->id }}" class="mt-4 scroll-mt-24 border-t border-slate-100 pt-4 first-of-type:border-0 first-of-type:pt-0 dark:border-slate-800">
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $question->askerVisibleTo(auth()->user()) ? $question->author->name : 'A student' }} asked {{ $question->created_at->diffForHumans() }}</p>
                        <p class="mt-1 whitespace-pre-wrap break-words text-sm">{{ $question->body }}</p>
                        <form method="POST" action="{{ route('questions.answer', $question) }}" class="mt-3">
                            @csrf @method('PATCH')
                            <textarea name="answer" rows="3" required maxlength="3000" aria-label="Your answer" placeholder="Write your answer. Everyone at school will be able to read it, with the question."
                                      class="w-full rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800"></textarea>
                            <div class="mt-2 flex flex-wrap items-center justify-end gap-2">
                                <x-report-button type="question" :id="$question->id" :owner="$question->user_id" label="Report to admins" class="mr-auto" />
                                <button form="dismiss-{{ $question->id }}" class="rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Remove</button>
                                <button class="rounded-lg bg-primary-500 px-4 py-2 text-xs font-bold text-white hover:bg-primary-600">Post answer</button>
                            </div>
                        </form>
                        <form id="dismiss-{{ $question->id }}" method="POST" action="{{ route('questions.destroy', $question) }}" data-confirm="Remove this question without answering it? The student won't be told why." class="hidden">@csrf @method('DELETE')</form>
                    </article>
                @empty
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">No questions waiting. When a student asks you something, it shows up here and you get a notification.</p>
                @endforelse
            </section>
        @else
            {{-- Everyone else: the form to ask --}}
            <form method="POST" action="{{ route('questions.store') }}" class="mt-5 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900" data-ask-form>
                @csrf
                <h2 class="font-bold">Ask a question</h2>
                @if($teachers->isEmpty())
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">There are no teachers on {{ config('app.name') }} yet.</p>
                @else
                    <label class="mt-3 block text-sm font-semibold" for="question-teacher">Teacher</label>
                    <select id="question-teacher" name="teacher_id" required class="mt-1 w-full rounded-xl border-slate-200 text-sm sm:w-80 dark:border-slate-700 dark:bg-slate-800">
                        <option value="">Choose a teacher</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((int) old('teacher_id') === $teacher->id)>{{ $teacher->name }}</option>
                        @endforeach
                    </select>
                    @error('teacher_id')<p class="mt-1 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror

                    <label class="mt-3 block text-sm font-semibold" for="question-body">Your question</label>
                    <textarea id="question-body" name="body" rows="3" required maxlength="{{ \App\Models\Question::MAX_LENGTH }}" data-draft="question" placeholder="What would you like to know?"
                              class="mt-1 w-full rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800">{{ old('body') }}</textarea>
                    <input type="hidden" name="_draft" value="question">
                    @error('body')<p class="mt-1 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                        <label class="flex items-start gap-2 text-sm">
                            <input type="checkbox" name="is_anonymous" value="1" @checked(old('is_anonymous', ! $errors->any())) class="mt-0.5 rounded border-slate-300 text-primary-600 dark:text-primary-400 dark:border-slate-600 dark:bg-slate-800">
                            <span><span class="font-semibold">Ask without my name</span><span class="block text-xs text-slate-500 dark:text-slate-400">The teacher and other students won't see who asked. School administrators can, to stop abuse.</span></span>
                        </label>
                        <button class="rounded-xl bg-primary-500 px-5 py-2 text-sm font-bold text-white hover:bg-primary-600">Send question</button>
                    </div>
                @endif
            </form>
        @endif

        {{-- The asker's own questions still waiting --}}
        @if($mine->isNotEmpty())
            <section class="mt-5 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900" data-my-questions>
                <h2 class="font-bold">Your questions waiting for an answer</h2>
                <ul class="mt-3 space-y-3">
                    @foreach($mine as $question)
                        <li id="question-{{ $question->id }}" class="flex items-start gap-3">
                            <div class="min-w-0 flex-1">
                                <p class="whitespace-pre-wrap break-words text-sm">{{ $question->body }}</p>
                                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">To {{ $question->teacher->name }} · {{ $question->created_at->diffForHumans() }} · {{ $question->is_anonymous ? 'Without your name' : 'With your name' }}</p>
                            </div>
                            <form method="POST" action="{{ route('questions.destroy', $question) }}" data-confirm="Withdraw this question?">
                                @csrf @method('DELETE')
                                <button class="rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10">Withdraw</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Administrators: everything not answered yet, with who asked --}}
        @if(auth()->user()->isAdmin() && $unanswered->isNotEmpty())
            <section class="mt-5 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900" data-unanswered-questions>
                <h2 class="font-bold">Not answered yet <span class="text-sm font-normal text-slate-500 dark:text-slate-400">· only administrators see this list</span></h2>
                <ul class="mt-3 space-y-3">
                    @foreach($unanswered as $question)
                        <li class="flex items-start gap-3">
                            <div class="min-w-0 flex-1">
                                <p class="whitespace-pre-wrap break-words text-sm">{{ $question->body }}</p>
                                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Asked by <span class="font-semibold">{{ $question->author->name }}</span>{{ $question->is_anonymous ? ' (anonymously)' : '' }} · to {{ $question->teacher->name }} · {{ $question->created_at->diffForHumans() }}</p>
                            </div>
                            <form method="POST" action="{{ route('questions.destroy', $question) }}" data-confirm="Remove this question?">
                                @csrf @method('DELETE')
                                <button class="rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10">Remove</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Answered questions, for everyone --}}
        <div class="mt-8 flex flex-wrap items-end justify-between gap-3">
            <h2 class="text-lg font-bold">Answered questions</h2>
            @if($answeredBy->count() > 1)
                <form method="GET" action="{{ route('questions.index') }}" class="flex items-center gap-2">
                    <label for="question-filter" class="text-xs font-semibold text-slate-600 dark:text-slate-300">Teacher</label>
                    <select id="question-filter" name="teacher" class="rounded-lg border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800">
                        <option value="">All teachers</option>
                        @foreach($answeredBy as $teacher)
                            <option value="{{ $teacher->id }}" @selected($teacherFilter === $teacher->id)>{{ $teacher->name }}</option>
                        @endforeach
                    </select>
                    <button class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Show</button>
                </form>
            @endif
        </div>

        <div class="mt-3 space-y-4">
            @forelse($answered as $question)
                <article id="question-{{ $question->id }}" class="scroll-mt-24 rounded-2xl bg-white p-5 shadow-sm target:ring-2 target:ring-primary-500 dark:bg-slate-900" data-answered-question="{{ $question->id }}">
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        @if($question->askerVisibleTo(auth()->user()))
                            @if($question->user_id === auth()->id())
                                You asked{{ $question->is_anonymous ? ' (without your name)' : '' }}
                            @else
                                {{ $question->author->name }} asked{{ $question->is_anonymous ? ' (anonymously: only administrators see this name)' : '' }}
                            @endif
                        @else
                            A student asked
                        @endif
                        · {{ $question->created_at->format('M j') }}
                    </p>
                    <p class="mt-1 whitespace-pre-wrap break-words font-semibold">{{ $question->body }}</p>
                    <div class="mt-3 flex gap-3 rounded-xl bg-primary-50/60 p-3 dark:bg-primary-500/10">
                        <x-avatar :user="$question->teacher" size="xs" />
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold text-primary-800 dark:text-primary-200">{{ $question->teacher->name }} answered · {{ $question->answered_at->diffForHumans() }}</p>
                            <p class="mt-1 whitespace-pre-wrap break-words text-sm text-slate-700 dark:text-slate-200">{{ $question->answer }}</p>
                        </div>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-3">
                        @if($question->teacher_id === auth()->id())
                            <details class="w-full">
                                <summary class="cursor-pointer text-xs font-semibold text-primary-700 hover:underline dark:text-primary-300">Edit your answer</summary>
                                <form method="POST" action="{{ route('questions.answer', $question) }}" class="mt-2">
                                    @csrf @method('PATCH')
                                    <textarea name="answer" rows="3" required maxlength="3000" aria-label="Your answer" class="w-full rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800">{{ $question->answer }}</textarea>
                                    <button class="mt-2 rounded-lg bg-primary-500 px-4 py-2 text-xs font-bold text-white hover:bg-primary-600">Save answer</button>
                                </form>
                            </details>
                        @endif
                        <x-report-button type="question" :id="$question->id" :owner="$question->user_id" />
                        @if(auth()->user()->isAdmin() || $question->teacher_id === auth()->id())
                            <form method="POST" action="{{ route('questions.destroy', $question) }}" data-confirm="Remove this question and its answer for everyone?">
                                @csrf @method('DELETE')
                                <button class="text-xs font-semibold text-rose-600 hover:underline dark:text-rose-400">Remove</button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                    <x-empty-state icon="question" title="No answered questions yet">
                        <x-slot:description>When a teacher answers a question, it shows up here for everyone to read.</x-slot:description>
                    </x-empty-state>
                </div>
            @endforelse
        </div>
        @if($answered->hasPages())<div class="mt-6">{{ $answered->links() }}</div>@endif
    </x-page>
</x-app-layout>
