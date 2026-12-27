{{-- Shown to someone who was blocked. It says nothing about why, so it reads like any
     profile that can't be opened. --}}
<x-app-layout title="Profile not available">
    <x-page width="narrow" :back="route('dashboard')" back-history>
        <section class="rounded-2xl bg-white p-8 text-center shadow-sm dark:bg-slate-900">
            <div class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300" aria-hidden="true">
                <x-icon name="user" class="h-8 w-8" />
            </div>
            <h1 class="mt-4 text-xl font-bold">This profile isn't available</h1>
            <p class="mx-auto mt-2 max-w-sm text-sm text-slate-600 dark:text-slate-300">It may have been removed, or you may not have access to it.</p>
            <a href="{{ route('dashboard') }}" class="mt-5 inline-block text-sm font-semibold text-primary-700 hover:underline dark:text-primary-300">Back to Home</a>
        </section>
    </x-page>
</x-app-layout>
