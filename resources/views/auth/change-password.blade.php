{{-- After signing in with a temporary password from an administrator. --}}
<x-guest-layout title="Choose a new password">
    <h1 class="text-xl font-bold">Choose a new password</h1>
    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
        You signed in with a temporary password from a school administrator. Choose your own now:
        the temporary one stops working once you do.
    </p>

    <form method="POST" action="{{ route('password.required.update') }}" class="mt-5">
        @csrf
        @method('PUT')
        {{-- For password managers: which account this password belongs to. --}}
        <input type="hidden" name="email" value="{{ auth()->user()->email }}" autocomplete="username">

        <div>
            <x-input-label for="password" value="New password" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autofocus autocomplete="new-password" minlength="10" aria-describedby="password-hint" />
            <p id="password-hint" class="mt-1 text-xs text-slate-500 dark:text-slate-400">At least 10 characters. A short phrase you can remember works well.</p>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password_confirmation" value="Type it again" />
            <x-text-input id="password_confirmation" class="mt-1 block w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
        </div>

        <div class="mt-5 flex items-center justify-between gap-3">
            <button type="submit" form="change-password-logout" class="text-sm font-semibold text-slate-600 hover:underline dark:text-slate-300">Sign out</button>
            <x-primary-button>Save new password</x-primary-button>
        </div>
    </form>
    <form method="POST" action="{{ route('logout') }}" id="change-password-logout" class="hidden">@csrf</form>
</x-guest-layout>
