@props(['size' => 'md', 'subtitle' => true])
@php
    $tile = $size === 'lg' ? 'h-11 w-11 rounded-2xl text-lg' : 'h-9 w-9 rounded-xl text-sm';
    $logo = \App\Support\Branding::logoUrl();
    $school = $subtitle ? \App\Support\Branding::schoolName() : null;
@endphp
<span {{ $attributes->merge(['class' => 'flex min-w-0 items-center gap-2.5']) }}>
    @if($logo)
        <img src="{{ $logo }}" alt="" class="{{ $tile }} shrink-0 object-cover">
    @else
        <span class="{{ $tile }} grid shrink-0 place-items-center bg-primary-500 font-bold text-white" aria-hidden="true">{{ \App\Support\Branding::initial() }}</span>
    @endif
    <span class="min-w-0 leading-tight">
        <span class="block truncate font-bold">{{ \App\Support\Branding::appName() }}</span>
        @if($school)
            <span class="block truncate text-xs font-medium text-slate-500 dark:text-slate-400">{{ $school }}</span>
        @endif
    </span>
</span>
