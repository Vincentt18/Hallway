@php
    $chip = [
        'offer' => 'bg-teal-50 text-teal-700 dark:bg-teal-500/15 dark:text-teal-300',
        'request' => 'bg-amber-50 text-amber-800 dark:bg-amber-500/15 dark:text-amber-200',
    ];
@endphp
<x-app-layout :title="'Tutoring'">
    <x-page title="Tutoring" description="Good at a subject? Offer to help. Stuck on one? Ask for help. We tell you when someone matches, and you take it from there in a chat.">
        <x-slot:actions>
            <button type="button" data-toggle-target="[data-tutoring-form]" class="inline-flex items-center gap-2 rounded-xl bg-primary-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-600"><x-icon name="plus" class="h-4 w-4" />New post</button>
        </x-slot:actions>

        <form data-tutoring-form method="POST" action="{{ route('tutoring.store') }}" class="mt-5 {{ $errors->any() ? '' : 'hidden' }} rounded-2xl bg-white p-5 shadow-sm sm:p-6 dark:bg-slate-900">
            @csrf
            <h2 class="text-lg font-bold">New tutoring post</h2>
            <fieldset class="mt-4">
                <legend class="text-sm font-semibold">I…</legend>
                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    @foreach(['offer' => ['can help', 'Others who need help with this subject will be told.'], 'request' => ['need help', 'People who offered to help with it will be told.']] as $value => [$label, $hint])
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50/60 dark:border-slate-700 dark:has-[:checked]:bg-primary-500/10">
                            <input type="radio" name="kind" value="{{ $value }}" required @checked(old('kind', 'request') === $value) class="mt-0.5 text-primary-600 dark:text-primary-400">
                            <span><span class="block text-sm font-semibold">I {{ $label }}</span><span class="block text-xs text-slate-500 dark:text-slate-400">{{ $hint }}</span></span>
                        </label>
                    @endforeach
                </div>
                @error('kind')<p class="mt-1 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            </fieldset>
            <label for="tutoring-subject" class="mt-4 block text-sm font-semibold">Subject</label>
            <select id="tutoring-subject" name="subject" required class="mt-1 w-full rounded-xl border-slate-200 text-sm sm:w-72 dark:border-slate-700 dark:bg-slate-800">
                <option value="">Choose a subject</option>
                @foreach(\App\Models\TutoringPost::subjects() as $option)
                    <option @selected(old('subject') === $option)>{{ $option }}</option>
                @endforeach
            </select>
            @error('subject')<p class="mt-1 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            <label for="tutoring-body" class="mt-4 block text-sm font-semibold">Details <span class="font-normal text-slate-500 dark:text-slate-400">(optional)</span></label>
            <textarea id="tutoring-body" name="body" rows="3" maxlength="1000" placeholder="Which topic, and when you're free. For example: “Quadratic equations, any lunch break this week.”"
                      class="mt-1 w-full rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800">{{ old('body') }}</textarea>
            @error('body')<p class="mt-1 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
            <div class="mt-5 flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                <button type="button" data-toggle-target="[data-tutoring-form]" class="rounded-xl px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Cancel</button>
                <button class="rounded-xl bg-primary-500 px-5 py-2 text-sm font-bold text-white hover:bg-primary-600">Post</button>
            </div>
        </form>

        {{-- Your open posts, each with who matches it --}}
        @if($mine->isNotEmpty())
            <section class="mt-5 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900" data-tutoring-mine>
                <h2 class="font-bold">Your posts and matches</h2>
                <div class="mt-3 divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($mine as ['post' => $post, 'matches' => $matches])
                        <div class="py-3 first:pt-0 last:pb-0" data-tutoring-post="{{ $post->id }}">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $chip[$post->kind] }}">{{ $post->isOffer() ? 'You can help' : 'You need help' }}</span>
                                <span class="font-semibold">{{ $post->subject }}</span>
                                <span class="text-xs text-slate-500 dark:text-slate-400">· {{ $post->created_at->diffForHumans() }}</span>
                                <div class="ml-auto flex gap-1">
                                    <form method="POST" action="{{ route('tutoring.status', $post) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="closed"><button class="rounded-lg px-2 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">{{ $post->isOffer() ? 'Close' : 'I found help' }}</button></form>
                                    <form method="POST" action="{{ route('tutoring.destroy', $post) }}" data-confirm="Delete your {{ $post->subject }} post?">@csrf @method('DELETE')<button class="rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10">Delete</button></form>
                                </div>
                            </div>
                            @if($matches->isEmpty())
                                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">No match yet. We'll send you a notification when someone {{ $post->isOffer() ? 'needs help with' : 'offers to help with' }} {{ $post->subject }}.</p>
                            @else
                                <p class="mt-2 text-xs font-semibold text-slate-600 dark:text-slate-300">{{ $post->isOffer() ? 'They need help:' : 'They can help:' }}</p>
                                <ul class="mt-1 space-y-2" data-tutoring-matches>
                                    @foreach($matches as $match)
                                        <li class="flex items-center gap-3">
                                            <x-avatar :user="$match->author" size="xs" />
                                            <div class="min-w-0 flex-1">
                                                <x-user-link :user="$match->author" class="text-sm font-semibold hover:text-primary-600 dark:hover:text-primary-300" />
                                                @if($match->body)<p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $match->body }}</p>@endif
                                            </div>
                                            @if($match->author->canBeMessagedBy(auth()->user()))
                                                <x-message-button :user="$match->author" class="shrink-0 bg-primary-500 text-white hover:bg-primary-600" />
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Filters --}}
        <form method="GET" action="{{ route('tutoring.index') }}" class="mt-6 flex flex-wrap items-center gap-2">
            <nav class="flex gap-2 overflow-x-auto" aria-label="Show posts">
                @foreach(['' => 'All'] + \App\Models\TutoringPost::KINDS as $value => $label)
                    <a href="{{ route('tutoring.index', array_filter(['kind' => $value ?: null, 'subject' => $subject])) }}" @if($kind === ($value ?: null)) aria-current="page" @endif
                       class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold {{ $kind === ($value ?: null) ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900' : 'bg-white text-slate-700 hover:bg-slate-100 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800' }}">{{ $label }}</a>
                @endforeach
            </nav>
            @if($kind)<input type="hidden" name="kind" value="{{ $kind }}">@endif
            <label class="ml-auto flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
                Subject
                <select name="subject" class="rounded-lg border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800">
                    <option value="">All subjects</option>
                    @foreach(\App\Models\TutoringPost::subjects() as $option)
                        <option @selected($subject === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
            <button class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Show</button>
        </form>

        <div class="mt-4 grid items-start gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse($posts as $post)
                <article class="flex flex-col rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900" data-tutoring-card="{{ $post->id }}">
                    <div class="flex items-start justify-between gap-2">
                        <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $chip[$post->kind] }}">{{ \App\Models\TutoringPost::KINDS[$post->kind] }}</span>
                        <x-report-button type="tutoring" :id="$post->id" :owner="$post->user_id" />
                    </div>
                    <h2 class="mt-3 font-bold">{{ $post->subject }}</h2>
                    @if($post->body)<p class="mt-1 line-clamp-4 whitespace-pre-line break-words text-sm text-slate-600 dark:text-slate-300">{{ $post->body }}</p>@endif
                    <div class="mt-4 flex items-center gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                        <x-avatar :user="$post->author" size="xs" />
                        <p class="min-w-0 flex-1 truncate text-xs text-slate-500 dark:text-slate-400">
                            {{ $post->user_id === auth()->id() ? 'You' : $post->author->name }}@if($post->author->grade) · {{ $post->author->grade }}@endif · {{ $post->created_at->diffForHumans() }}
                        </p>
                    </div>
                    @if($post->user_id !== auth()->id() && $post->author->canBeMessagedBy(auth()->user()))
                        <x-message-button :user="$post->author" :label="$post->isOffer() ? 'Ask for help' : 'Offer to help'"
                            class="mt-3 w-full justify-center rounded-xl bg-primary-500 py-2 text-sm text-white hover:bg-primary-600" />
                    @elseif(auth()->user()->isAdmin() && $post->user_id !== auth()->id())
                        <form method="POST" action="{{ route('tutoring.destroy', $post) }}" data-confirm="Delete this tutoring post?" class="mt-3">@csrf @method('DELETE')<button class="w-full rounded-xl border border-slate-200 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-50 dark:border-slate-700 dark:text-rose-400 dark:hover:bg-rose-500/10">Delete</button></form>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl bg-white shadow-sm sm:col-span-2 lg:col-span-3 dark:bg-slate-900">
                    <x-empty-state icon="tutoring" :title="$subject ? 'Nobody has posted about '.$subject.' yet' : 'No tutoring posts yet'">
                        <x-slot:description>Be the first: offer to help with a subject you're good at, or ask for help with one you find hard.</x-slot:description>
                        <button type="button" data-toggle-target="[data-tutoring-form]" class="rounded-xl bg-primary-500 px-4 py-2 text-sm font-semibold text-white">New post</button>
                    </x-empty-state>
                </div>
            @endforelse
        </div>
        @if($posts->hasPages())<div class="mt-6">{{ $posts->links() }}</div>@endif

        @if($closed->isNotEmpty())
            <details class="mt-6 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                <summary class="cursor-pointer text-sm font-semibold">Your closed posts</summary>
                <ul class="mt-3 space-y-2">
                    @foreach($closed as $post)
                        <li class="flex items-center gap-2 text-sm">
                            <span class="min-w-0 flex-1 truncate">{{ $post->headline() }} · closed {{ $post->closed_at->diffForHumans() }}</span>
                            <form method="POST" action="{{ route('tutoring.status', $post) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="open"><button class="rounded-lg px-2 py-1 text-xs font-semibold text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-primary-500/10">Open again</button></form>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
    </x-page>
</x-app-layout>
