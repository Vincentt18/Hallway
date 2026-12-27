{{-- A Report button (resources/js/reports.js opens the dialog). Hidden on your own content. --}}
@props(['type', 'id', 'owner' => null, 'label' => 'Report'])
@if((int) $owner !== (int) auth()->id())
    <button type="button" data-report="{{ $type }}" data-report-id="{{ $id }}" {{ $attributes->merge(['class' => 'text-xs font-semibold text-slate-500 hover:text-rose-600 dark:text-slate-400 dark:hover:text-rose-300']) }}>{{ $label }}</button>
@endif
