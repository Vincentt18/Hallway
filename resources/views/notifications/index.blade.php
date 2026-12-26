<x-app-layout>
    <div class="mx-auto max-w-3xl">
        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-bold">Notifications</h1>
            <button type="button" data-mark-all-read class="rounded-lg text-sm font-semibold text-primary-600 dark:text-primary-300">Mark all as read</button>
        </div>
        <div class="mt-5 space-y-3">
            @foreach($notifications as $notification)
                <button type="button" data-notification-read="{{ $notification->id }}" class="w-full rounded-2xl {{ $notification->read_at ? 'bg-white' : 'border border-indigo-100 bg-indigo-50' }} p-4 text-left shadow-sm dark:bg-slate-900">
                    <span class="block font-bold text-sm">{{ data_get($notification->data,'title','Notification') }}</span>
                    <span class="mt-1 block text-sm text-slate-500 dark:text-slate-400">{{ data_get($notification->data,'message','') }}</span>
                </button>
            @endforeach
        </div>
    </div>
</x-app-layout>
