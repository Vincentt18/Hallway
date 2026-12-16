<x-app-layout>
    <div class="mx-auto max-w-5xl">
        <h1 class="text-2xl font-bold">Reports</h1>
        <div class="mt-5 space-y-3">
            @foreach($reports as $report)
                <article class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                    <div class="flex items-start justify-between gap-4"><div><span class="text-xs font-bold text-rose-600">{{ ucfirst($report->status) }}</span><h2 class="mt-1 font-bold">{{ $report->reason }}</h2><p class="mt-1 text-sm text-slate-500">{{ $report->details ?: 'No details provided.' }}</p><p class="mt-2 text-xs text-slate-400">Reported by {{ $report->reporter->name }}</p></div>
                    <form method="POST" action="{{ route('admin.reports.update',$report) }}" class="grid gap-2">@csrf @method('PATCH')<select name="status" class="rounded-lg border-slate-200 text-xs dark:border-slate-700 dark:bg-slate-800"><option value="open" @selected($report->status==='open')>Open</option><option value="dismissed" @selected($report->status==='dismissed')>Dismiss</option><option value="resolved" @selected($report->status==='resolved')>Resolve</option></select><select name="action" class="rounded-lg border-slate-200 text-xs dark:border-slate-700 dark:bg-slate-800"><option value="none">No action</option><option value="delete_content">Delete content</option><option value="warn">Warn user</option><option value="suspend">Suspend user</option><option value="ban">Ban user</option></select><button class="rounded-lg bg-primary-500 px-3 py-2 text-xs font-bold text-white">Apply</button></form></div>
                </article>
            @endforeach
        </div>
    </div>
</x-app-layout>
