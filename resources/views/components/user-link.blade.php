{{-- A user's name linking to their profile, or plain text for the "Deleted user" stand-in. --}}
@props(['user'])
@if($user->isDeletedPlaceholder())
    <span {{ $attributes->merge(['class' => 'italic text-slate-400']) }}>{{ $user->name }}</span>
@else
    <a href="{{ route('profile.show', $user) }}" {{ $attributes }}>{{ $user->name }}</a>
@endif
