<x-app-layout>
    <div class="mx-auto max-w-5xl">
        <div class="flex items-center justify-between gap-3">
            <h1 class="text-2xl font-bold">Messages</h1>
            @if($conversations->isNotEmpty())
                <button type="button" data-toggle-target="[data-new-message]" class="inline-flex items-center gap-2 rounded-xl bg-primary-500 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-600">
                    <x-icon name="plus" class="h-4 w-4" />New message
                </button>
            @endif
        </div>

        {{-- Start a chat with a friend. Open by default when there are no chats yet. --}}
        <section data-new-message class="{{ $conversations->isEmpty() ? '' : 'hidden' }} mt-5 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900">
            @if($conversations->isEmpty())
                <x-empty-state icon="messages" title="No conversations yet" compact>
                    <x-slot:description>Start a chat with one of your friends below. To message anyone else, open their profile and choose Message.</x-slot:description>
                </x-empty-state>
            @else
                <h2 class="font-bold">Start a conversation</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Pick a friend, or open anyone's profile and choose Message.</p>
            @endif
            @if($contacts->isNotEmpty())
                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                    @foreach($contacts as $contact)
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 p-3 dark:border-slate-800">
                            <span class="flex min-w-0 items-center gap-3">
                                <x-avatar :user="$contact" size="sm" />
                                <span class="truncate text-sm font-semibold">{{ $contact->name }}</span>
                            </span>
                            <x-message-button :user="$contact" class="bg-primary-50 text-primary-700 hover:bg-primary-100 dark:bg-primary-500/20 dark:text-primary-200 dark:hover:bg-primary-500/30" />
                        </div>
                    @endforeach
                </div>
            @else
                <div class="mt-4 rounded-xl bg-slate-50 p-4 text-center text-sm text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    You haven't added any friends yet.
                    <a href="{{ route('friends.index') }}" class="font-semibold text-primary-600 hover:underline dark:text-primary-300">Find people you know</a>
                </div>
            @endif
        </section>

        @if($conversations->isNotEmpty())
            <div class="mt-5 grid overflow-hidden rounded-2xl bg-white shadow-sm dark:bg-slate-900 md:grid-cols-[300px_minmax(0,1fr)]">
                <aside class="border-r border-slate-100 p-3 dark:border-slate-800">
                    @foreach($conversations as $conversation)
                        <a href="{{ route('messages.show',$conversation) }}" class="flex items-center gap-3 rounded-xl p-3 hover:bg-slate-50 dark:hover:bg-slate-800">
                            @php($other = $conversation->otherParticipant(auth()->user()))
                            @if($other)
                                <x-avatar :user="$other" size="lg" />
                            @else
                                <span aria-hidden="true" class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-slate-400 font-bold text-white dark:bg-slate-600">{{ $conversation->isDirect() ? '?' : mb_strtoupper(mb_substr($conversation->displayNameFor(auth()->user()), 0, 1)) }}</span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <div class="flex items-baseline justify-between gap-2">
                                    <p class="truncate text-sm {{ ($conversation->unread_count ?? 0) > 0 ? 'font-bold' : 'font-semibold' }}">{{ $conversation->displayNameFor(auth()->user()) }}</p>
                                    @if($conversation->latestMessage)
                                        <span class="shrink-0 text-[11px] text-slate-500 dark:text-slate-400">{{ $conversation->latestMessage->created_at->shortAbsoluteDiffForHumans() }}</span>
                                    @endif
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $conversation->latestMessage?->body ?? ($conversation->latestMessage?->image ? 'Photo' : 'No messages yet') }}</p>
                                    @if(($conversation->unread_count ?? 0) > 0)
                                        <span class="shrink-0 rounded-full bg-primary-500 px-2 py-0.5 text-[11px] font-bold text-white">{{ $conversation->unread_count }}<span class="sr-only"> unread</span></span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                </aside>
                <div class="hidden min-h-96 md:block">
                    <x-empty-state icon="messages" title="Choose a chat" class="h-full justify-center">
                        <x-slot:description>Pick a conversation on the left to read and reply.</x-slot:description>
                    </x-empty-state>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
