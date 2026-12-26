@props(['icon' => null, 'title', 'compact' => false])
{{-- A friendly "nothing here yet" panel that says what to do next. Put action buttons in the slot. --}}
<div {{ $attributes->merge(['class' => 'flex flex-col items-center text-center '.($compact ? 'px-4 py-6' : 'px-6 py-10')]) }}>
    @if($icon)
        <span class="grid {{ $compact ? 'h-10 w-10' : 'h-12 w-12' }} place-items-center rounded-2xl bg-primary-50 text-primary-600 dark:bg-primary-500/20 dark:text-primary-300" aria-hidden="true">
            <x-icon :name="$icon" class="{{ $compact ? 'h-5 w-5' : 'h-6 w-6' }}" />
        </span>
    @endif
    <p class="{{ $icon ? 'mt-3' : '' }} font-semibold text-slate-800 dark:text-slate-100">{{ $title }}</p>
    @isset($description)
        <p class="mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-400">{{ $description }}</p>
    @endisset
    @if(trim($slot) !== '')
        <div class="mt-4 flex flex-wrap justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
