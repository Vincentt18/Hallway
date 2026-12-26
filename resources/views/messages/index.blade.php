<x-app-layout>
    <div class="mx-auto max-w-5xl">
        <h1 class="text-2xl font-bold">Messages</h1>
        <div class="mt-5 grid overflow-hidden rounded-2xl bg-white shadow-sm dark:bg-slate-900 md:grid-cols-[300px_minmax(0,1fr)]">
            <aside class="border-r border-slate-100 p-3 dark:border-slate-800">
                @forelse($conversations as $conversation)
                    <a href="{{ route('messages.show',$conversation) }}" class="flex items-center gap-3 rounded-xl p-3 hover:bg-slate-50 dark:hover:bg-slate-800">
                        @php($other = $conversation->otherParticipant(auth()->user()))
                        @if($other)
                            <x-avatar :user="$other" size="lg" />
                        @else
                            <span aria-hidden="true" class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-slate-400 font-bold text-white dark:bg-slate-600">{{ $conversation->isDirect() ? '?' : mb_strtoupper(mb_substr($conversation->displayNameFor(auth()->user()), 0, 1)) }}</span>
                        @endif
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-sm">{{ $conversation->displayNameFor(auth()->user()) }}</p>
                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $conversation->latestMessage?->body ?? 'Start chatting' }}</p>
                            @if(($conversation->unread_count ?? 0) > 0)
                                <span class="mt-1 inline-flex rounded-full bg-primary-500 px-2 py-0.5 text-xs font-bold text-white">{{ $conversation->unread_count }}</span>
                            @endif
                        </div>
                    </a>
                @empty
                    <div class="p-5 text-center text-sm text-slate-500 dark:text-slate-400">No conversations yet.</div>
                @endforelse
            </aside>
            <div class="hidden min-h-96 items-center justify-center text-sm text-slate-500 md:flex dark:text-slate-400">Select a conversation</div>
        </div>
    </div>
</x-app-layout>
