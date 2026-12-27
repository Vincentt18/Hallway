{{-- People this user has blocked, with a way to unblock each. --}}
@php($blockedUsers = $user->blockedUsers()->orderByPivot('created_at', 'desc')->get())
<section id="blocked" class="scroll-mt-24 rounded-2xl bg-white p-5 shadow-sm sm:p-6 dark:bg-slate-900">
    <header>
        <h2 class="text-lg font-bold">Blocked people</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">You and the people you block don't see each other's posts, comments or profiles, and can't message each other. They aren't told. To block someone, open their profile or your chat with them and choose Block.</p>
    </header>
    @if($blockedUsers->isEmpty())
        <p class="mt-4 rounded-xl bg-slate-50 p-4 text-sm text-slate-600 dark:bg-slate-800 dark:text-slate-300">You haven't blocked anyone.</p>
    @else
        <ul class="mt-4 space-y-2">
            @foreach($blockedUsers as $blocked)
                <li class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 px-3 py-2.5 dark:border-slate-800">
                    <span class="flex min-w-0 items-center gap-3">
                        <x-avatar :user="$blocked" size="sm" />
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-semibold">{{ $blocked->name }}</span>
                            <span class="block text-xs text-slate-500 dark:text-slate-400">Blocked {{ $blocked->pivot->created_at->diffForHumans() }}</span>
                        </span>
                    </span>
                    <form method="POST" action="{{ route('users.unblock', $blocked) }}" data-confirm="Unblock {{ $blocked->name }}?" data-confirm-button="Unblock">
                        @csrf @method('DELETE')
                        <button class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Unblock</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
</section>
