<x-app-layout>
    <div class="mx-auto max-w-7xl">
        <div class="flex items-center justify-between">
            <div><span class="text-xs font-bold text-primary-600 dark:text-primary-300">ADMINISTRATION</span><h1 class="mt-1 text-2xl font-bold">Dashboard</h1></div>
        </div>
        <div class="mt-5 grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
            @foreach(['users'=>'Total users','pending'=>'Pending approvals','posts_today'=>'Posts today','open_reports'=>'Open reports','open_flags'=>'Flagged wording','groups'=>'Active groups'] as $key=>$label)
                <div class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900"><p class="text-xs font-bold text-slate-500 dark:text-slate-400">{{ $label }}</p><p data-admin-count class="mt-2 text-3xl font-bold" data-count="{{ $stats[$key] }}">0</p></div>
            @endforeach
        </div>
        <div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_360px]">
            <section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900"><h2 class="font-bold">New users — 30 days</h2><canvas id="users-chart" class="mt-5 h-64 w-full"></canvas></section>
            <section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900"><h2 class="font-bold">Open reports</h2><div class="mt-4 space-y-3">@foreach($reports as $report)<div class="rounded-xl border border-slate-100 p-3 dark:border-slate-800"><p class="text-sm font-bold">{{ $report->reason }}</p><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $report->reporter->name }}</p></div>@endforeach</div><a href="{{ route('admin.reports') }}" class="mt-4 block text-sm font-bold text-primary-600 dark:text-primary-300">Review reports →</a><a href="{{ route('admin.flags') }}" class="mt-2 block text-sm font-bold text-primary-600 dark:text-primary-300">Review flagged wording ({{ $stats['open_flags'] }}) →</a></section>
        </div>
    </div>
    <script nonce="{{ Vite::cspNonce() }}">
        window.adminChartData = @json(['labels'=>$newUsers->pluck('date'),'counts'=>$newUsers->pluck('count')]);
    </script>
</x-app-layout>
