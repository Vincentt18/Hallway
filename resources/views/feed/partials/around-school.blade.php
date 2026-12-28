{{-- Phones and tablets: the side column's boxes as a row you swipe through, placed a couple
     of posts into the feed. Wide screens show them beside the feed instead. The boxes are
     stretched to the tallest one, so shorter boxes don't leave a gap under them. --}}
<section class="-mx-3 xl:hidden sm:mx-0" aria-labelledby="around-school-title" data-around-school>
    <h2 id="around-school-title" class="px-3 text-sm font-bold text-slate-700 sm:px-0 dark:text-slate-200">Around school</h2>
    <div class="mt-2 flex snap-x snap-mandatory gap-3 overflow-x-auto px-3 pb-2 sm:px-0" tabindex="0" aria-label="Around school, scroll sideways for more">
        @foreach(['wrap-up', 'upcoming', 'open-polls', 'my-groups', 'people'] as $box)
            @php($html = trim(view('feed.partials.'.$box, compact('upcoming', 'lastEvent', 'openPolls', 'myGroups', 'groupCount', 'people'))->render()))
            @if($html !== '')
                <div class="w-[85%] max-w-[320px] shrink-0 snap-start [&>*]:h-full">{!! $html !!}</div>
            @endif
        @endforeach
    </div>
</section>
