<x-app-layout>
    <x-page width="narrow" title="Notifications" description="Replies, likes, friend requests and news from school.">
        @if($notifications->contains(fn ($notification) => ! $notification->read_at))
            <x-slot:actions>
                <button type="button" data-mark-all-read class="rounded-lg px-3 py-2 text-sm font-semibold text-primary-700 hover:bg-white dark:text-primary-300 dark:hover:bg-slate-900">Mark all as read</button>
            </x-slot:actions>
        @endif
        <div class="mt-5 space-y-3">
            @forelse($notifications as $notification)
                <button type="button" data-notification-read="{{ $notification->id }}" class="w-full rounded-2xl {{ $notification->read_at ? 'bg-white dark:bg-slate-900' : 'border border-primary-100 bg-primary-50 dark:border-primary-500/40 dark:bg-primary-500/10' }} p-4 text-left shadow-sm">
                    <span class="block font-bold text-sm">{{ data_get($notification->data,'title','Notification') }}</span>
                    <span class="mt-1 block text-sm text-slate-500 dark:text-slate-400">{{ data_get($notification->data,'message','') }}</span>
                </button>
            @empty
                <div class="rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                    <x-empty-state icon="bell" title="You're all caught up">
                        <x-slot:description>Likes, comments, friend requests and messages from moderators will show up here.</x-slot:description>
                    </x-empty-state>
                </div>
            @endforelse
        </div>
    </x-page>
</x-app-layout>
