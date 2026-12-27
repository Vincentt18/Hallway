{{--
    The frame of every page: one of two widths, so titles and content don't jump around
    between pages, and the same header everywhere (title, a line of description, the main
    actions on the right, and a way back on detail pages).

    <x-page title="Groups" description="Clubs, classes and teams." width="wide">
        <x-slot:actions>…buttons…</x-slot:actions>
        …content…
    </x-page>
--}}
@props([
    'title' => null,
    'description' => null,
    'width' => 'wide',
    'back' => null,
    'backLabel' => 'Back',
    'backHistory' => false,
])
{{-- The wide frame fills the content area, so a narrow page lines up with its left edge:
     every title starts in the same place. --}}
@if($title)
    {{-- Names the browser tab after the page; the layout renders after its content. --}}
    @php(View::share('pageTitle', strip_tags((string) $title)))
@endif
<div {{ $attributes->class(['w-full', $width === 'narrow' ? 'max-w-3xl' : 'mx-auto max-w-5xl']) }}>
    @if($back)
        <a href="{{ $back }}" @if($backHistory) data-back @endif data-back-link
           class="-ml-2 mb-3 inline-flex items-center gap-1 rounded-lg px-2 py-1 text-sm font-semibold text-slate-600 hover:bg-white hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-900 dark:hover:text-white">
            <x-icon name="chevron-left" class="h-4 w-4" />{{ $backLabel }}
        </a>
    @endif
    @if($title)
        <header class="flex flex-wrap items-end justify-between gap-3" data-page-header>
            <div class="min-w-0">
                <h1 class="text-2xl font-bold">{{ $title }}</h1>
                @if($description)
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif
    {{ $slot }}
</div>
