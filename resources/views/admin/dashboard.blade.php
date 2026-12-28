<x-app-layout :title="'Admin dashboard'">
    <div class="mx-auto max-w-7xl">
        <div class="flex items-center justify-between">
            <div><span class="text-xs font-bold text-primary-600 dark:text-primary-300">ADMINISTRATION</span><h1 class="mt-1 text-2xl font-bold">Dashboard</h1></div>
        </div>
        @if($mail['warning'])
            <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-100" role="status" data-mail-warning>
                <p class="font-bold">{{ $mail['exhausted'] ? 'Today\'s email limit is used up' : 'Today\'s email limit is almost used up' }}</p>
                <p class="mt-1">Hallway has sent {{ $mail['sent'] }} of the {{ $mail['limit'] }} emails your email service allows today ({{ $mail['verification'] }} sign-up {{ Str::plural('verification', $mail['verification']) }}).
                    {{ $mail['exhausted'] ? 'New students won\'t get their verification email until tomorrow; they\'re told to tap Resend then.' : 'New students may not get their verification email until tomorrow.' }}
                    To spread sign-ups out, open registration to one class or grade at a time.</p>
            </div>
        @endif
        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach([
                'users' => ['Total users', null],
                'active_week' => ['Active this week', 'Students who opened Hallway in the last 7 days'],
                'pending' => ['Pending approvals', null],
                'posts_today' => ['Posts today', null],
                'open_reports' => ['Open reports', null],
                'open_flags' => ['Flagged wording', null],
                'groups' => ['Active groups', null],
                'emails_today' => ['Emails sent today', $mail['limit'] ? "{$mail['verification']} sign-up ".Str::plural('verification', $mail['verification'])." · limit {$mail['limit']} a day" : "{$mail['verification']} sign-up ".Str::plural('verification', $mail['verification'])],
            ] as $key => [$label, $hint])
                <div class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900" data-stat="{{ $key }}">
                    <p class="text-xs font-bold text-slate-500 dark:text-slate-400">{{ $label }}</p>
                    <p data-admin-count class="mt-2 text-3xl font-bold tabular-nums {{ $key === 'emails_today' && $mail['warning'] ? 'text-amber-600 dark:text-amber-300' : '' }}" data-count="{{ $stats[$key] }}">{{ number_format($stats[$key]) }}</p>
                    @if($hint)<p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $hint }}</p>@endif
                </div>
            @endforeach
        </div>
        <div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_360px]">
            <div class="space-y-5">
                <section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                    <div class="flex items-baseline justify-between gap-3">
                        <h2 class="font-bold">New users — last 30 days</h2>
                        @if($newUsers->sum('count') > 0)<p class="text-sm text-slate-600 dark:text-slate-300"><span class="font-bold text-slate-900 dark:text-white">{{ $newUsers->sum('count') }}</span> joined</p>@endif
                    </div>
                    @if($newUsers->sum('count') > 0)
                        @include('admin.partials.day-chart', ['days' => $newUsers, 'id' => 'signups', 'noun' => 'new account'])
                    @else
                        <x-empty-state icon="users" title="No new sign-ups in the last 30 days" class="h-44 justify-center"><x-slot:description>New accounts will be charted here.</x-slot:description></x-empty-state>
                    @endif
                </section>
                <div class="grid gap-5 xl:grid-cols-2">
                <section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900" data-posts-chart>
                    <div class="flex items-baseline justify-between gap-3">
                        <h2 class="font-bold">Posts per day — last 30 days</h2>
                        @if($postsPerDay->sum('count') > 0)<p class="text-sm text-slate-600 dark:text-slate-300"><span class="font-bold text-slate-900 dark:text-white">{{ round($postsPerDay->sum('count') / 30, 1) }}</span> a day on average</p>@endif
                    </div>
                    @if($postsPerDay->sum('count') > 0)
                        @include('admin.partials.day-chart', ['days' => $postsPerDay, 'id' => 'posts', 'noun' => 'post'])
                    @else
                        <x-empty-state icon="feed" title="No posts in the last 30 days" class="h-44 justify-center"><x-slot:description>Posts will be charted here.</x-slot:description></x-empty-state>
                    @endif
                </section>
                <section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900" data-reports-chart>
                    <div class="flex items-baseline justify-between gap-3">
                        <h2 class="font-bold">Reports per week — last 12 weeks</h2>
                        @if($reportsPerWeek->sum('count') > 0)<p class="text-sm text-slate-600 dark:text-slate-300"><span class="font-bold text-slate-900 dark:text-white">{{ $reportsPerWeek->last()['count'] }}</span> this week</p>@endif
                    </div>
                    @if($reportsPerWeek->sum('count') > 0)
                        @include('admin.partials.day-chart', ['days' => $reportsPerWeek, 'id' => 'reports', 'noun' => 'report', 'unit' => 'week'])
                    @else
                        <x-empty-state icon="reports" title="No reports in the last 12 weeks" class="h-44 justify-center"><x-slot:description>Reports from students will be charted here, week by week.</x-slot:description></x-empty-state>
                    @endif
                </section>
                </div>
            </div>
            <section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900"><h2 class="font-bold">Open reports</h2><div class="mt-4 space-y-3">@forelse($reports as $report)<div class="rounded-xl border border-slate-100 p-3 dark:border-slate-800"><p class="text-sm font-bold">{{ $report->reason }}</p><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $report->reporter->name }}</p></div>@empty<p class="text-sm text-slate-500 dark:text-slate-400">Nothing waiting for review.</p>@endforelse</div><a href="{{ route('admin.reports') }}" class="mt-4 block text-sm font-bold text-primary-600 dark:text-primary-300">Review reports →</a><a href="{{ route('admin.flags') }}" class="mt-2 block text-sm font-bold text-primary-600 dark:text-primary-300">Review flagged wording ({{ $stats['open_flags'] }}) →</a><a href="{{ route('admin.suggestions') }}" class="mt-2 block text-sm font-bold text-primary-600 dark:text-primary-300">Read new suggestions ({{ $stats['new_suggestions'] }}) →</a></section>
        </div>
    </div>
</x-app-layout>
