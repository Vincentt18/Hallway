<x-app-layout :title="'Awaiting approval'">
    <div class="mx-auto max-w-xl py-16 text-center">
        <div class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-amber-100 text-3xl">✓</div>
        <h1 class="mt-6 text-2xl font-bold text-slate-900 dark:text-white">Account awaiting approval</h1>
        <p class="mt-3 leading-7 text-slate-600 dark:text-slate-400">Your registration was received. An administrator or your school's imported class roster will approve access.</p>
        <form method="POST" action="{{ route('logout') }}" class="mt-6">@csrf
            <button class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700">Log out</button>
        </form>
    </div>
</x-app-layout>
