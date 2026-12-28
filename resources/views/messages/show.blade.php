@php
    $other = $conversation->otherParticipant(auth()->user());
    $isGroup = ! $conversation->isDirect();
    $lastDay = null;
    $blockedChat = $other && \App\Support\Blocks::between(auth()->user(), $other);
@endphp
<x-app-layout :title="$conversation->displayNameFor(auth()->user())">
    <x-page>
        <div class="grid overflow-hidden rounded-2xl bg-white shadow-sm dark:bg-slate-900 md:grid-cols-[300px_minmax(0,1fr)]">
            {{-- Other chats, beside this one on wide screens. Phones show one or the other. --}}
            <aside class="hidden overflow-y-auto border-r border-slate-100 p-3 md:block md:h-[calc(100dvh-8rem)] dark:border-slate-800">
                <div class="mb-2 flex items-center justify-between px-2">
                    <h2 class="font-bold">Chats</h2>
                    <a href="{{ route('messages.index') }}" class="text-sm font-semibold text-primary-700 hover:underline dark:text-primary-300">New message</a>
                </div>
                @include('messages.partials.conversation-list', ['active' => $conversation])
            </aside>

            <section class="flex h-[calc(100dvh-11.5rem)] min-h-[22rem] flex-col md:h-[calc(100dvh-8rem)]" aria-labelledby="chat-title">
                <header class="flex items-center gap-3 border-b border-slate-100 px-3 py-3 sm:px-5 dark:border-slate-800">
                    <a href="{{ route('messages.index') }}" class="-ml-1 grid h-9 w-9 place-items-center rounded-full text-slate-600 hover:bg-slate-100 md:hidden dark:text-slate-300 dark:hover:bg-slate-800" aria-label="Back to chats">
                        <x-icon name="back" class="h-5 w-5" />
                    </a>
                    @if($other)
                        <x-avatar :user="$other" />
                    @endif
                    <div class="min-w-0">
                        <h1 id="chat-title" class="truncate font-bold">
                            @if($other)
                                <a href="{{ route('profile.show', $other) }}" class="hover:underline">{{ $other->name }}</a>
                            @else
                                {{ $conversation->displayNameFor(auth()->user()) }}
                            @endif
                        </h1>
                        @if($isGroup)
                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $conversation->users->count() }} members</p>
                        @elseif($other && ($other->grade || $other->section))
                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ collect([$other->grade, $other->section])->filter()->join(' · ') }}</p>
                        @endif
                    </div>
                    @if($other && ! $blockedChat)
                        <div class="ml-auto"><x-block-button :user="$other" /></div>
                    @endif
                </header>

                <div id="chat-messages" data-conversation="{{ $conversation->id }}" data-last-id="{{ $conversation->messages->max('id') ?? 0 }}" data-group="{{ $isGroup ? '1' : '0' }}"
                     class="flex-1 space-y-3 overflow-y-auto p-4 sm:p-5" aria-live="polite" aria-label="Messages">
                    @forelse($conversation->messages as $message)
                        @if($message->created_at->toDateString() !== $lastDay)
                            @php($lastDay = $message->created_at->toDateString())
                            <div class="flex justify-center pt-2" data-day="{{ $lastDay }}">
                                <span class="rounded-full bg-slate-100 px-3 py-1 text-[11px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $message->chatDayLabel() }}</span>
                            </div>
                        @endif
                        @include('messages.partials.message', ['message' => $message, 'showSender' => $isGroup])
                    @empty
                        <div data-chat-empty class="grid h-full place-items-center text-center">
                            <p class="text-sm text-slate-500 dark:text-slate-400">No messages yet.<br>Say hello to start the conversation.</p>
                        </div>
                    @endforelse
                </div>
                {{-- Under your last message once the others have read it (chat.js keeps it current). --}}
                <p data-chat-seen class="-mt-2 px-5 pb-2 text-right text-[11px] font-semibold text-slate-500 empty:hidden dark:text-slate-400">{{ $conversation->seenLabelFor(auth()->user()) }}</p>

                @if($conversation->isClosedFor(auth()->user()))
                    <p class="border-t border-slate-100 p-4 text-center text-sm text-slate-500 dark:border-slate-800 dark:text-slate-400">This account has been deleted. You can't reply to this conversation.</p>
                @elseif($blockedChat)
                    <div class="border-t border-slate-100 p-4 text-center text-sm text-slate-600 dark:border-slate-800 dark:text-slate-300">
                        @if(auth()->user()->hasBlocked($other))
                            You blocked {{ $other->name }}, so you can't message each other.
                            <form method="POST" action="{{ route('users.unblock', $other) }}" class="mt-2" data-confirm="Unblock {{ $other->name }}?" data-confirm-button="Unblock">
                                @csrf @method('DELETE')
                                <button class="font-semibold text-primary-700 hover:underline dark:text-primary-300">Unblock</button>
                            </form>
                        @else
                            You can't reply to this conversation.
                        @endif
                    </div>
                @else
                    <form method="POST" action="{{ route('messages.store',$conversation) }}" enctype="multipart/form-data" data-chat-form class="border-t border-slate-100 p-3 dark:border-slate-800">
                        @csrf
                        <div data-chat-attachment class="mb-2 hidden items-center gap-2 rounded-lg bg-slate-100 px-3 py-1.5 text-xs dark:bg-slate-800">
                            <x-icon name="photo" class="h-4 w-4 shrink-0 text-slate-500 dark:text-slate-400" />
                            <span data-chat-attachment-name class="min-w-0 flex-1 truncate"></span>
                            <button type="button" data-chat-attachment-clear class="rounded p-0.5 hover:bg-slate-200 dark:hover:bg-slate-700" aria-label="Remove picture">
                                <x-icon name="close" class="h-3.5 w-3.5" />
                            </button>
                        </div>
                        <div class="flex items-end gap-2">
                            <label class="grid h-10 w-10 shrink-0 cursor-pointer place-items-center rounded-xl text-slate-500 hover:bg-slate-100 focus-within:ring-2 focus-within:ring-primary-500 dark:text-slate-400 dark:hover:bg-slate-800" title="Attach a picture">
                                <x-icon name="photo" class="h-5 w-5" />
                                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="sr-only" id="chat-image" aria-label="Attach image" data-chat-image>
                            </label>
                            <textarea name="body" rows="1" maxlength="5000" placeholder="Write a message..." aria-label="Message" data-chat-input data-draft="chat-{{ $conversation->id }}" data-draft-quiet
                                      class="max-h-32 min-h-10 min-w-0 flex-1 resize-none rounded-xl border-slate-200 py-2 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800"></textarea>
                            <button type="submit" class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-primary-500 text-white hover:bg-primary-600 disabled:opacity-50" aria-label="Send">
                                <x-icon name="send" class="h-5 w-5" />
                            </button>
                        </div>
                        <p class="mt-1 hidden px-12 text-[11px] text-slate-500 sm:block dark:text-slate-400">Enter to send · Shift + Enter for a new line</p>
                    </form>
                @endif
            </section>
        </div>
    </x-page>
</x-app-layout>
