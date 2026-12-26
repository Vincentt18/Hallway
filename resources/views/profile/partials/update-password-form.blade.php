<section id="password" class="scroll-mt-24 rounded-2xl bg-white p-5 shadow-sm sm:p-6 dark:bg-slate-900">
    <header>
        <h2 class="text-lg font-bold">Password</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Changing your password signs you out on your other phones and computers.</p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-5 space-y-5">
        @csrf
        @method('put')

        <div>
            <label for="update_password_current_password" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Current password</label>
            <input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password" class="mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 sm:max-w-md dark:border-slate-700 dark:bg-slate-800">
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="update_password_password" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">New password</label>
                <input id="update_password_password" name="password" type="password" autocomplete="new-password" minlength="10" aria-describedby="update_password_password-hint" class="mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800">
                <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
            </div>
            <div>
                <label for="update_password_password_confirmation" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Type it again</label>
                <input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800">
                <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
            </div>
        </div>
        <p id="update_password_password-hint" class="-mt-2 text-xs text-slate-500 dark:text-slate-400">At least 10 characters. A short phrase you can remember works well.</p>

        <div class="flex justify-end">
            <button type="submit" class="rounded-xl bg-primary-500 px-5 py-2.5 text-sm font-bold text-white hover:bg-primary-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">Change password</button>
        </div>
    </form>
</section>
