{{-- One section link, shared by the desktop sidebar and the phone menu. --}}
<a href="{{ $item['url'] }}"
   @if($item['active']) aria-current="page" @endif
   class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ $item['active']
        ? 'bg-primary-50 text-primary-700 dark:bg-primary-500/20 dark:text-white'
        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
    <x-icon :name="$item['icon']" />
    <span class="flex-1">{{ $item['label'] }}</span>
    {{-- Kept in the page even at zero (hidden), so resources/js/badges.js can show it later. --}}
    @if($item['key'] ?? null)
        <span data-badge="{{ $item['key'] }}" data-badge-max="99" @class(['min-w-5 rounded-full bg-rose-500 px-1.5 py-0.5 text-center text-[11px] font-bold leading-none text-white', 'hidden' => ! $item['badge']])>
            <span data-badge-count>{{ $item['badge'] ? ($item['badge'] > 99 ? '99+' : $item['badge']) : '' }}</span><span class="sr-only" data-badge-sr="new">{{ $item['badge'] ? ' new' : '' }}</span>
        </span>
    @endif
</a>
