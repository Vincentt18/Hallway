<x-app-layout :title="'Banned words'">
    <div class="mx-auto max-w-3xl">
        <h1 class="text-2xl font-bold">Banned words</h1>
        <form method="POST" action="{{ route('admin.banned-words.store') }}" class="mt-5 flex gap-2">@csrf<input name="word" aria-label="Banned word or phrase" required maxlength="100" placeholder="Word or phrase" class="flex-1 rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800"><select name="severity" aria-label="What happens when it is used" class="rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800"><option value="block">Block</option><option value="warn">Warn</option></select><button class="rounded-xl bg-primary-500 px-4 text-sm font-bold text-white">Add</button></form>
        <div class="mt-5 space-y-2">@foreach($words as $word)<div class="flex items-center justify-between rounded-xl bg-white p-4 text-sm shadow-sm dark:bg-slate-900"><span><strong>{{ $word->word }}</strong> · {{ ucfirst($word->severity) }}</span><form method="POST" action="{{ route('admin.banned-words.delete',$word) }}">@csrf @method('DELETE')<button class="text-xs text-rose-500">Remove</button></form></div>@endforeach</div>
    </div>
</x-app-layout>
