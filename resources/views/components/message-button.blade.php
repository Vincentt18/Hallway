@props(['user', 'label' => 'Message'])
{{-- Opens (or creates) the direct chat with $user. A plain form, so it works without JavaScript. --}}
<form method="POST" action="{{ route('messages.direct', $user) }}" class="inline">
    @csrf
    <button {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-xs font-semibold']) }}>
        <x-icon name="messages" class="h-4 w-4" />{{ $label }}
    </button>
</form>
