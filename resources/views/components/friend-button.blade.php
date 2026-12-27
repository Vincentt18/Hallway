{{-- The friend action for $user, as the signed-in user should see it. resources/js/friends.js
     swaps this whole block for the server's new copy after each click. Pass status="none"
     when it is already known (e.g. suggestions) to save a query. compact shortens "Add friend"
     to "Add", for narrow boxes. --}}
@props(['user', 'status' => null, 'friendship' => null, 'full' => false, 'compact' => false])
@php
    $viewer = auth()->user();
    if ($status === null || ($status === 'incoming' && ! $friendship)) {
        $friendship = $viewer->friendshipWith($user);
        $status = $viewer->friendStatusFrom($user, $friendship);
    }
    $width = $full ? 'w-full justify-center' : '';
@endphp
@if($status !== 'self')
    <div data-friend-button="{{ $user->id }}" data-friend-state="{{ $status }}" @if($full) data-full="1" @endif @if($compact) data-compact="1" @endif {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2 '.($full ? 'w-full' : '')]) }}>
        @switch($status)
            @case('friends')
                <span class="{{ $width }} inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-200">
                    <x-icon name="friends" class="h-4 w-4" />Friends
                </span>
                @break
            @case('requested')
                <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    <x-icon name="friends" class="h-4 w-4" />Request sent
                </span>
                <button type="button" data-friend-action="cancel" data-user="{{ $user->id }}" class="rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Cancel</button>
                @break
            @case('incoming')
                <button type="button" data-friend-action="accept" data-friendship="{{ $friendship->id }}" data-user="{{ $user->id }}" class="rounded-lg bg-primary-500 px-3 py-2 text-xs font-bold text-white hover:bg-primary-600">Accept request</button>
                <button type="button" data-friend-action="decline" data-friendship="{{ $friendship->id }}" data-user="{{ $user->id }}" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Decline</button>
                @break
            @default
                <button type="button" data-friend-action="send" data-user="{{ $user->id }}" @if($compact) aria-label="Add {{ $user->name }} as a friend" @endif class="{{ $width }} inline-flex items-center gap-1.5 rounded-lg bg-primary-500 px-3 py-2 text-xs font-bold text-white hover:bg-primary-600">
                    <x-icon name="plus" class="h-4 w-4" />{{ $compact ? 'Add' : 'Add friend' }}
                </button>
        @endswitch
    </div>
@endif
