{{-- Confirms an action ("Item posted.") or explains why it didn't work, after a page reload.
     Breeze's short status codes (e.g. "profile-updated") are shown by their own forms, so
     only sentences appear here. --}}
@php
    $error = session('error');
    $status = session('status');
    $message = is_string($error) ? $error : (is_string($status) && str_contains($status, ' ') ? $status : null);
@endphp
@if($message)
    <div x-data="toast" x-show="show" x-transition.opacity.duration.300ms role="{{ $error ? 'alert' : 'status' }}"
         class="fixed inset-x-3 bottom-[calc(5rem+env(safe-area-inset-bottom))] z-50 mx-auto flex max-w-md items-center gap-3 rounded-2xl bg-slate-900 px-4 py-3 text-sm text-white shadow-xl lg:bottom-6 lg:left-auto lg:right-6 lg:mx-0 dark:bg-white dark:text-slate-900">
        <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full {{ $error ? 'bg-rose-500' : 'bg-emerald-500' }} text-white" aria-hidden="true">
            @if($error)
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M12 7v6M12 17h.01"/></svg>
            @else
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5L20 7"/></svg>
            @endif
        </span>
        <span class="flex-1">{{ $message }}</span>
        <button type="button" x-on:click="close" class="text-slate-300 hover:text-white dark:text-slate-500 dark:hover:text-slate-900" aria-label="Dismiss">
            <x-icon name="close" class="h-4 w-4" />
        </button>
    </div>
@endif
