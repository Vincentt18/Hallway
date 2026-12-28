{{-- In December and January: a nudge to look back at the year (App\Support\WrapUp). --}}
@if(\App\Support\WrapUp::inSeason())
    <a href="{{ route('wrap-up') }}" class="block rounded-2xl bg-gradient-to-br from-primary-600 to-teal-500 p-5 text-white shadow-sm hover:opacity-95" data-wrap-up-card>
        <p class="text-xs font-bold uppercase tracking-wide text-white/80">{{ \App\Support\WrapUp::seasonYear() }} wrapped</p>
        <p class="mt-1 text-lg font-bold">Your year in {{ config('app.name') }}</p>
        <p class="mt-1 text-sm text-white/90">Your posts, events and the badges you earned.</p>
    </a>
@endif
