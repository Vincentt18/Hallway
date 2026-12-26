{{-- One chat message. resources/js/chat.js builds the same markup for messages that arrive live. --}}
@php($mine = $message->sender_id === auth()->id())
<div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}" data-message-id="{{ $message->id }}">
    <div class="flex max-w-[85%] flex-col sm:max-w-[70%] {{ $mine ? 'items-end' : 'items-start' }}">
        @if($showSender && ! $mine)
            <span class="mb-0.5 px-1 text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $message->sender->name }}</span>
        @endif
        <div class="break-words rounded-2xl px-4 py-2 text-sm {{ $mine ? 'rounded-br-md bg-primary-500 text-white' : 'rounded-bl-md bg-slate-100 dark:bg-slate-800' }}">
            @if($message->body)<p class="whitespace-pre-line">{{ $message->body }}</p>@endif
            @if($message->image)
                <a href="{{ route('messages.image', $message) }}" target="_blank" rel="noopener" class="block">
                    <img src="{{ route('messages.image', $message) }}" alt="Picture sent by {{ $mine ? 'you' : $message->sender->name }}" class="{{ $message->body ? 'mt-2' : '' }} max-h-64 rounded-xl">
                </a>
            @endif
        </div>
        <time datetime="{{ $message->created_at->toIso8601String() }}" class="mt-1 px-1 text-[11px] text-slate-500 dark:text-slate-400">{{ $message->created_at->format('g:i A') }}</time>
    </div>
</div>
