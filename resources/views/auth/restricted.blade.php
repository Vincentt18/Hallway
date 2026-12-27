<x-guest-layout title="Account restricted">
    <div class="mx-auto max-w-xl py-12 text-center">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Account access unavailable</h1>
        <p class="mt-3 leading-7 text-slate-600 dark:text-slate-400">Please contact your school administrator if you believe this is a mistake.</p>
        <a href="{{ route('login') }}" class="mt-6 inline-flex rounded-xl bg-primary-500 px-5 py-2.5 text-sm font-semibold text-white">Return to sign in</a>
    </div>
</x-guest-layout>
