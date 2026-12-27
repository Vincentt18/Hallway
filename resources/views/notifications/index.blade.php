@php($hasUnread = $notifications->contains(fn ($notification) => ! $notification->read_at))
<x-app-layout>
    <x-page width="narrow" title="Notifications" description="Replies, likes, friend requests and news from school.">
        @if($hasUnread)
            <x-slot:actions>
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button class="rounded-lg px-3 py-2 text-sm font-semibold text-primary-700 hover:bg-white dark:text-primary-300 dark:hover:bg-slate-900">Mark all as read</button>
                </form>
            </x-slot:actions>
        @endif

        @if($notifications->isEmpty())
            <div class="mt-5 rounded-2xl bg-white shadow-sm dark:bg-slate-900">
                <x-empty-state icon="bell" title="You're all caught up">
                    <x-slot:description>Likes, comments, friend requests and messages from moderators will show up here.</x-slot:description>
                </x-empty-state>
            </div>
        @else
            <ul class="mt-5 space-y-2" role="list">
                @foreach($notifications as $notification)
                    @php($unread = ! $notification->read_at)
                    @php($hasTarget = \App\Support\NotificationLink::target($notification) !== null)
                    @php($tag = $hasTarget ? 'a' : 'div')
                    <li data-notification="{{ $notification->id }}" data-unread="{{ $unread ? '1' : '0' }}">
                        <{{ $tag }} @if($hasTarget) href="{{ route('notifications.open', $notification->id) }}" @endif
                            class="flex items-start gap-3 rounded-2xl p-4 shadow-sm {{ $unread ? 'border border-primary-100 bg-primary-50 dark:border-primary-500/40 dark:bg-primary-500/10' : 'bg-white dark:bg-slate-900' }} {{ $hasTarget ? 'hover:bg-slate-50 dark:hover:bg-slate-800' : '' }}">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full {{ $unread ? 'bg-primary-500 text-white' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}" aria-hidden="true">
                                <x-icon :name="\App\Support\NotificationLink::icon($notification)" class="h-5 w-5" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-baseline justify-between gap-3">
                                    <span class="text-sm font-bold">@if($unread)<span class="sr-only">Unread: </span>@endif{{ data_get($notification->data, 'title', 'Notification') }}</span>
                                    <time datetime="{{ $notification->created_at->toIso8601String() }}" title="{{ $notification->created_at->format('M j, Y g:i A') }}" class="shrink-0 text-xs text-slate-500 dark:text-slate-400">{{ $notification->created_at->diffForHumans(short: true) }}</time>
                                </span>
                                <span class="mt-0.5 block text-sm text-slate-600 dark:text-slate-300">{{ data_get($notification->data, 'message', '') }}</span>
                            </span>
                            @if($unread)
                                <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-primary-500" aria-hidden="true"></span>
                            @endif
                        </{{ $tag }}>
                        {{-- Nothing to open: it can still be marked as read on its own. --}}
                        @if($unread && ! $hasTarget)
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}" class="mt-1 text-right">
                                @csrf
                                <button class="rounded-lg px-2 py-1 text-xs font-semibold text-primary-700 hover:bg-white dark:text-primary-300 dark:hover:bg-slate-900">Mark as read</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="mt-5">{{ $notifications->links() }}</div>
        @endif
    </x-page>
</x-app-layout>
