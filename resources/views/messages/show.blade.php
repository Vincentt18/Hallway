<x-app-layout>
    <div class="mx-auto max-w-4xl">
        <div class="overflow-hidden rounded-2xl bg-white shadow-sm dark:bg-slate-900">
            <header class="border-b border-slate-100 px-5 py-4 font-bold dark:border-slate-800">{{ $conversation->displayNameFor(auth()->user()) }}</header>
            <div id="chat-messages" data-conversation="{{ $conversation->id }}" data-last-id="{{ $conversation->messages->max('id') ?? 0 }}" class="h-[480px] space-y-3 overflow-y-auto p-5">
                @foreach($conversation->messages as $message)
                    <div class="flex {{ $message->sender_id === auth()->id() ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[75%] rounded-2xl {{ $message->sender_id === auth()->id() ? 'bg-primary-500 text-white' : 'bg-slate-100 dark:bg-slate-800' }} px-4 py-2 text-sm">
                            @if($message->body)<p>{{ $message->body }}</p>@endif
                            @if($message->image)<img src="{{ route('messages.image',$message) }}" alt="Chat image" class="mt-2 max-h-64 rounded-xl">@endif
                        </div>
                    </div>
                @endforeach
            </div>
            @if($conversation->isClosedFor(auth()->user()))
                <p class="border-t border-slate-100 p-4 text-center text-sm text-slate-500 dark:border-slate-800 dark:text-slate-400">This account has been deleted. You can't reply to this conversation.</p>
            @else
            <form method="POST" action="{{ route('messages.store',$conversation) }}" enctype="multipart/form-data" data-chat-form class="flex gap-2 border-t border-slate-100 p-3 dark:border-slate-800">
                @csrf
                <input type="text" name="body" placeholder="Write a message..." class="min-w-0 flex-1 rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800">
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="peer sr-only" id="chat-image" aria-label="Attach image">
                <label for="chat-image" class="grid w-10 place-items-center rounded-xl text-slate-500 hover:bg-slate-100 peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500 dark:text-slate-400" aria-hidden="true">+</label>
                <button class="rounded-xl bg-primary-500 px-4 text-sm font-bold text-white">Send</button>
            </form>
            @endif
        </div>
    </div>
</x-app-layout>
