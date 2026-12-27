<section id="delete-account" class="scroll-mt-24 rounded-2xl border border-rose-200 bg-white p-5 shadow-sm sm:p-6 dark:border-rose-500/30 dark:bg-slate-900">
    <header>
        <h2 class="text-lg font-bold text-rose-700 dark:text-rose-300">Delete account</h2>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
            This can't be undone. Your account is removed for good, along with everything you added:
            posts, comments, messages, photos, shared files and suggestions, and the events and polls
            you created. Groups you own are kept for their members: each one goes to another teacher
            in the group, or to a school administrator.
        </p>
    </header>

    <button type="button" x-data="modalTrigger" data-modal="confirm-user-deletion" x-on:click.prevent="open"
            class="mt-4 rounded-xl border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 dark:border-rose-500/40 dark:text-rose-300 dark:hover:bg-rose-500/10">
        Delete my account…
    </button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-bold">Delete your account for good?</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Enter your password to confirm. You'll be signed out straight away.</p>

            <div class="mt-5">
                <label for="password" class="sr-only">Password</label>
                <input id="password" name="password" type="password" placeholder="Password" autocomplete="current-password"
                       class="block w-full rounded-xl border-slate-200 text-sm focus:border-rose-500 focus:ring-rose-500 sm:w-3/4 dark:border-slate-700 dark:bg-slate-800">
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <button type="button" x-on:click="close" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Keep my account</button>
                <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2 text-sm font-bold text-white hover:bg-rose-700">Delete account</button>
            </div>
        </form>
    </x-modal>
</section>
