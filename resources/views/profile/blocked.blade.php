{{-- Shown to someone who opens the profile of a person they blocked. --}}
<x-app-layout :title="$user->name">
    <x-page width="narrow" :back="route('dashboard')" back-history>
        <section class="rounded-2xl bg-white p-8 text-center shadow-sm dark:bg-slate-900">
            <div class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300" aria-hidden="true">
                <x-icon name="banned" class="h-8 w-8" />
            </div>
            <h1 class="mt-4 text-xl font-bold">You blocked {{ $user->name }}</h1>
            <p class="mx-auto mt-2 max-w-sm text-sm text-slate-600 dark:text-slate-300">You don't see each other's posts, comments or profiles, and neither of you can message the other. They haven't been told.</p>
            <form method="POST" action="{{ route('users.unblock', $user) }}" class="mt-5" data-confirm="Unblock {{ $user->name }}? You'll see each other's posts again and they can message you, depending on your privacy settings." data-confirm-button="Unblock">
                @csrf @method('DELETE')
                <button class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Unblock</button>
            </form>
        </section>
    </x-page>
</x-app-layout>
