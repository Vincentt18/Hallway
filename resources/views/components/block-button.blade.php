{{-- "Block" for someone else's profile or chat. Hidden for teachers and administrators,
     who can't be blocked (problems with them go through Report). --}}
@props(['user'])
@if(\App\Support\Blocks::canBlock(auth()->user(), $user) && $user->exists)
    <form method="POST" action="{{ route('users.block', $user) }}" class="inline"
          data-confirm="Block {{ $user->name }}? You won't see each other's posts, comments or profiles, and they won't be able to message you or send friend requests. They won't be told."
          data-confirm-button="Block">
        @csrf
        <button {{ $attributes->merge(['class' => 'rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-rose-50 hover:text-rose-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-rose-300']) }}>Block</button>
    </form>
@endif
