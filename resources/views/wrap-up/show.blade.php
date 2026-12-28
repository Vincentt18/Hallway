@php
    $stats = $wrap['stats'];
    $tiles = collect([
        ['posts', 'posts shared', 'posts'],
        ['reactions_received', 'reactions on your posts', 'heart'],
        ['comments', 'comments written', 'comment'],
        ['messages', 'messages sent', 'messages'],
        ['events', 'events you went to', 'events'],
        ['groups', 'groups joined', 'groups'],
        ['friends', 'new friends', 'friends'],
        ['votes', 'polls and quizzes answered', 'polls'],
        ['questions', 'questions asked', 'question'],
        ['answers', 'questions answered', 'question'],
        ['tutoring_offers', 'offers to tutor', 'tutoring'],
    ])->filter(fn ($tile) => $stats[$tile[0]] > 0 || in_array($tile[0], ['posts', 'reactions_received', 'comments', 'events'], true));
    $earned = collect($wrap['badges'])->where('earned', true);
@endphp
<x-app-layout :title="'Your '.$wrap['year'].' in Hallway'">
    <x-page width="narrow">
        <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-primary-600 via-indigo-600 to-teal-500 p-6 text-white shadow-lg sm:p-8" data-wrap-up>
            <p class="text-sm font-semibold text-white/80">{{ auth()->user()->name }}</p>
            <h1 class="mt-1 text-3xl font-bold sm:text-4xl">Your {{ $wrap['year'] }} in {{ config('app.name') }}</h1>
            <p class="mt-2 max-w-md text-sm text-white/90">
                @if($wrap['quiet'])
                    A quiet year so far. Post, join a group or go to an event, and this page fills up.
                @else
                    Here's what you shared, joined and celebrated this year.@if($wrap['busiest_month']) Your busiest month was <span class="font-bold">{{ $wrap['busiest_month'] }}</span>.@endif
                @endif
            </p>
            @if(count($years) > 1)
                <nav class="mt-4 flex flex-wrap gap-2" aria-label="Choose a year">
                    @foreach($years as $year)
                        <a href="{{ route('wrap-up', $year) }}" @if($year === $wrap['year']) aria-current="page" @endif class="rounded-full px-3 py-1 text-xs font-bold {{ $year === $wrap['year'] ? 'bg-white text-primary-700' : 'bg-white/20 text-white hover:bg-white/30' }}">{{ $year }}</a>
                    @endforeach
                </nav>
            @endif
        </header>

        <section class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3" aria-label="Your numbers">
            @foreach($tiles as [$key, $label, $icon])
                <div class="rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900" data-wrap-stat="{{ $key }}">
                    <x-icon :name="$icon" class="h-5 w-5 text-primary-600 dark:text-primary-300" />
                    <p class="mt-2 text-3xl font-bold tabular-nums">{{ number_format($stats[$key]) }}</p>
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $label }}</p>
                </div>
            @endforeach
            @if($wrap['favorite_reaction'])
                <div class="rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900">
                    <span class="text-3xl" aria-hidden="true">{{ $wrap['favorite_reaction']['emoji'] }}</span>
                    <p class="mt-2 text-lg font-bold">{{ $wrap['favorite_reaction']['label'] }}</p>
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">your favourite reaction</p>
                </div>
            @endif
        </section>

        @if($wrap['top_post'])
            <section class="mt-5 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900" data-wrap-top-post>
                <h2 class="font-bold">Your most loved post</h2>
                <a href="{{ route('posts.show', $wrap['top_post']) }}" class="mt-3 block rounded-xl border border-slate-100 p-4 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800">
                    <p class="line-clamp-4 whitespace-pre-line text-sm">{{ $wrap['top_post']->body ?: 'A post with a link or photos' }}</p>
                    <p class="mt-2 text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $wrap['top_post']->likes_count }} {{ Str::plural('reaction', $wrap['top_post']->likes_count) }} · {{ $wrap['top_post']->created_at->format('M j') }}</p>
                </a>
            </section>
        @endif

        <section class="mt-5 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900" data-wrap-badges>
            <h2 class="font-bold">Badges <span class="text-sm font-normal text-slate-500 dark:text-slate-400">· {{ $earned->count() }} of {{ count($wrap['badges']) }} earned</span></h2>
            <ul class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach($wrap['badges'] as $badge)
                    <li @class(['flex items-center gap-3 rounded-xl p-3', 'bg-amber-50 dark:bg-amber-500/10' => $badge['earned'], 'bg-slate-50 opacity-60 dark:bg-slate-800/60' => ! $badge['earned']]) @if($badge['earned']) data-badge-earned="{{ $badge['key'] }}" @endif>
                        <span class="text-2xl {{ $badge['earned'] ? '' : 'grayscale' }}" aria-hidden="true">{{ $badge['emoji'] }}</span>
                        <span class="min-w-0">
                            <span class="block text-sm font-bold">{{ $badge['title'] }}@unless($badge['earned'])<span class="sr-only"> (not earned yet)</span>@endunless</span>
                            <span class="block text-xs text-slate-600 dark:text-slate-300">{{ $badge['description'] }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
        <p class="mt-4 text-center text-xs text-slate-500 dark:text-slate-400">Only you can see this page.</p>
    </x-page>
</x-app-layout>
