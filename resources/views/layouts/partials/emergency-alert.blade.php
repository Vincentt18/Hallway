{{-- The emergency alert, on every page (App\Support\EmergencyAlert). Not dismissible: it
     comes down when an administrator clears it or its end time passes. --}}
@php $alert = \App\Support\EmergencyAlert::current(); @endphp
@if($alert)
    <div role="alert" class="relative z-50 bg-rose-600 text-white" data-emergency-alert>
        <div class="mx-auto flex max-w-7xl items-start gap-3 px-4 py-3 sm:px-6 lg:px-8">
            <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/></svg>
            <div class="min-w-0 flex-1">
                <p class="whitespace-pre-line break-words text-sm font-bold sm:text-base">{{ $alert['message'] }}</p>
                <p class="mt-0.5 text-xs text-rose-50">School alert · {{ $alert['set_at']->isToday() ? 'today at '.$alert['set_at']->format('g:i A') : $alert['set_at']->format('M j, g:i A') }}</p>
            </div>
        </div>
    </div>
@endif
