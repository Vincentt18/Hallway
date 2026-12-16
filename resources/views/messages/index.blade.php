<x-app-layout>
    <div class="mx-auto max-w-5xl">
        <h1 class="text-2xl font-bold">Messages</h1>
        <div class="mt-5 grid overflow-hidden rounded-2xl bg-white shadow-sm dark:bg-slate-900 md:grid-cols-[300px_minmax(0,1fr)]">
            <aside class="border-r border-slate-100 p-3 dark:border-slate-800">
                @forelse($conversations as $conversation)
                    @php($other=$conversation->users->firstWhere('id','!=',auth()->id()))
                    <a href="{{ route('messages.show',$conversation) }}" class="flex items-center gap-3 rounded-xl p-3 hover:bg-slate-50 dark:hover:bg-slate-800">
                        <span class="grid h-11 w-11 place-items-center rounded-full bg-primary-100 font-bold text-primary-700">{{ strtoupper(substr($other?->name ?? $conversation->title ?? 'G',0,1)) }}</span>
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-sm">{{ $other?->name ?? $conversation->title ?? 'Group chat' }}</p>
                            <p class="truncate text-xs text-slate-400">{{ $conversation->latestMessage?->body ?? 'Start chatting' }}</p>
                            @if(($conversation->unread_count ?? 0) > 0)
                                <span class="mt-1 inline-flex rounded-full bg-primary-500 px-2 py-0.5 text-xs font-bold text-white">{{ $conversation->unread_count }}</span>
                            @endif
                        </div>
                    </a>
                @empty
                    <div class="p-5 text-center text-sm text-slate-500">No conversations yet.</div>
                @endforelse
            </aside>
            <div class="hidden min-h-96 items-center justify-center text-sm text-slate-400 md:flex">Select a conversation</div>
        </div>
    </div>
</x-app-layout>
