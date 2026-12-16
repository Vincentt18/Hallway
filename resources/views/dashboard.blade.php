<x-app-layout>
    <div class="grid gap-6 lg:grid-cols-[220px_minmax(0,1fr)_280px]" data-page-enter>
        <aside class="hidden lg:block">
            <div class="sticky top-20 space-y-2 rounded-2xl bg-white p-3 shadow-sm dark:bg-slate-900">
                @foreach ([['Home', '⌂'], ['Friends', '♙'], ['Groups', '◫'], ['Events', '□'], ['Messages', '◌']] as $item)
                    <button class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-left text-sm font-semibold text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800"><span class="text-lg">{{ $item[1] }}</span>{{ $item[0] }}</button>
                @endforeach
            </div>
        </aside>
        <section>
            <div class="rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900">
                <div class="flex gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-primary-100 text-sm font-bold text-primary-700">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
                    <button class="w-full rounded-xl bg-slate-100 px-4 text-left text-sm text-slate-500 hover:bg-slate-50 dark:bg-slate-800">Share something with your school...</button>
                </div>
            </div>
            <div class="mt-4 rounded-2xl border border-indigo-100 bg-indigo-50 p-5 dark:border-indigo-950 dark:bg-indigo-950/30" data-feed-item>
                <span class="rounded-full bg-primary-500 px-2 py-1 text-xs font-bold text-white">OFFICIAL</span>
                <h2 class="mt-3 font-bold">Welcome to SchoolConnect</h2>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Please review the school rules and help keep our community kind and safe.</p>
            </div>
        </section>
        <aside class="hidden lg:block">
            <div class="sticky top-20 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
                <h2 class="font-bold">Upcoming</h2>
                <p class="mt-3 text-sm text-slate-500">No upcoming events yet.</p>
            </div>
        </aside>
    </div>
</x-app-layout>
