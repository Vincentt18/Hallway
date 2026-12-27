{{-- Desktop: every section, on every page. Phones and tablets use the bottom bar instead. --}}
<aside class="hidden w-56 shrink-0 lg:block" aria-label="Main navigation">
    <nav class="sticky top-16 max-h-[calc(100vh-4rem)] space-y-5 overflow-y-auto pb-6 pt-4">
        @foreach($navigation['sections'] as $title => $items)
            <div>
                <p class="px-3 pb-1 text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">{{ $title }}</p>
                <div class="space-y-0.5">
                    @foreach($items as $item)
                        @include('layouts.partials.nav-link')
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>
</aside>
