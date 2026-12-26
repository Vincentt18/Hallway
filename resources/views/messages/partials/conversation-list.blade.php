{{-- The user's chats. $active is the open chat, if any, and is marked as the current page. --}}
@php($active = $active ?? null)
<nav aria-label="Chats" class="space-y-1">
    @foreach($conversations as $item)
        @php($other = $item->otherParticipant(auth()->user()))
        @php($unread = $active?->is($item) ? 0 : ($item->unread_count ?? 0))
        <a href="{{ route('messages.show', $item) }}" @if($active?->is($item)) aria-current="page" @endif
           class="flex items-center gap-3 rounded-xl p-3 hover:bg-slate-50 aria-[current=page]:bg-primary-50 dark:hover:bg-slate-800 dark:aria-[current=page]:bg-primary-500/15">
            @if($other)
                <x-avatar :user="$other" size="lg" />
            @else
                <span aria-hidden="true" class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-slate-400 font-bold text-white dark:bg-slate-600">{{ $item->isDirect() ? '?' : mb_strtoupper(mb_substr($item->displayNameFor(auth()->user()), 0, 1)) }}</span>
            @endif
            <div class="min-w-0 flex-1">
                <div class="flex items-baseline justify-between gap-2">
                    <p class="truncate text-sm {{ $unread > 0 ? 'font-bold' : 'font-semibold' }}">{{ $item->displayNameFor(auth()->user()) }}</p>
                    @if($item->latestMessage)
                        <span class="shrink-0 text-[11px] text-slate-500 dark:text-slate-400">{{ $item->latestMessage->created_at->shortAbsoluteDiffForHumans() }}</span>
                    @endif
                </div>
                <div class="flex items-center justify-between gap-2">
                    <p data-chat-preview="{{ $item->id }}" class="truncate text-xs {{ $unread > 0 ? 'font-semibold text-slate-700 dark:text-slate-200' : 'text-slate-500 dark:text-slate-400' }}">
                        @if($item->latestMessage && $item->latestMessage->sender_id === auth()->id())You: @endif{{ $item->latestMessage?->body ?: ($item->latestMessage?->image ? 'Photo' : 'No messages yet') }}
                    </p>
                    @if($unread > 0)
                        <span class="shrink-0 rounded-full bg-primary-500 px-2 py-0.5 text-[11px] font-bold text-white">{{ $unread }}<span class="sr-only"> unread</span></span>
                    @endif
                </div>
            </div>
        </a>
    @endforeach
</nav>
