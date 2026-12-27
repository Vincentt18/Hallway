{{-- A search box that filters the list on this page. Keeps the other filters (hidden). --}}
@props(['action', 'value' => '', 'placeholder' => 'Search', 'label' => 'Search', 'keep' => []])
<form method="GET" action="{{ $action }}" role="search" {{ $attributes->merge(['class' => 'flex gap-2']) }}>
    @foreach($keep as $name => $kept)
        @if(filled($kept))<input type="hidden" name="{{ $name }}" value="{{ $kept }}">@endif
    @endforeach
    <div class="relative flex-1">
        <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500 dark:text-slate-400" />
        <input type="search" name="q" value="{{ $value }}" aria-label="{{ $label }}" placeholder="{{ $placeholder }}"
               class="w-full rounded-xl border-slate-200 pl-9 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-900">
    </div>
    <button class="rounded-xl bg-slate-900 px-4 text-sm font-semibold text-white hover:bg-slate-700 dark:bg-white dark:text-slate-900">Search</button>
    @if(filled($value))
        <a href="{{ $action.(collect($keep)->filter()->isNotEmpty() ? '?'.http_build_query(collect($keep)->filter()->all()) : '') }}" class="grid place-items-center rounded-xl px-3 text-sm font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Clear</a>
    @endif
</form>
