<x-app-layout>
    <div class="mx-auto max-w-xl rounded-2xl bg-white p-6 shadow-sm dark:bg-slate-900">
        <span class="rounded-full bg-teal-50 px-3 py-1 text-xs font-bold text-teal-700">Private suggestion</span>
        <h1 class="mt-4 text-2xl font-bold">Suggestion box</h1>
        <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Your name is hidden from other users. Administrators can see who submitted a suggestion.</p>
        <form method="POST" action="{{ route('suggestions.store') }}" class="mt-5">@csrf<textarea name="body" required minlength="10" maxlength="5000" rows="6" placeholder="Share a suggestion..." class="w-full rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800"></textarea><button class="mt-3 rounded-xl bg-primary-500 px-5 py-3 text-sm font-bold text-white">Submit suggestion</button></form>
    </div>
</x-app-layout>
