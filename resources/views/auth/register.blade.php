<x-guest-layout title="Create account">
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div>
            <x-input-label for="name" :value="__('Full name')" />
            <x-text-input id="name" class="mt-1 block w-full rounded-xl" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>
        <div class="mt-4">
            <x-input-label for="email" :value="__('School email')" />
            <x-text-input id="email" class="mt-1 block w-full rounded-xl" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <x-input-label for="student_id" :value="__('Student ID')" />
                <x-text-input id="student_id" class="mt-1 block w-full rounded-xl" type="text" name="student_id" :value="old('student_id')" required />
                <x-input-error :messages="$errors->get('student_id')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="grade" :value="__('Grade level')" />
                <select id="grade" name="grade" required class="mt-1 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800">
                    @for ($grade = 7; $grade <= 12; $grade++)
                        <option value="Grade {{ $grade }}" @selected(old('grade') === 'Grade '.$grade)>Grade {{ $grade }}</option>
                    @endfor
                </select>
            </div>
        </div>
        <div class="mt-4">
            <x-input-label for="section" :value="__('Section')" />
            <x-text-input id="section" class="mt-1 block w-full rounded-xl" type="text" name="section" :value="old('section')" required />
            <x-input-error :messages="$errors->get('section')" class="mt-2" />
        </div>
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="mt-1 block w-full rounded-xl" type="password" name="password" required autocomplete="new-password" minlength="10" aria-describedby="password-hint" />
            <p id="password-hint" class="mt-1 text-xs text-slate-500 dark:text-slate-400">At least 10 characters. A short phrase you can remember works well.</p>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm password')" />
            <x-text-input id="password_confirmation" class="mt-1 block w-full rounded-xl" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>
        <label class="mt-5 flex items-start gap-3 text-sm text-slate-600 dark:text-slate-300">
            <input type="checkbox" name="terms" value="1" required class="mt-0.5 rounded border-slate-300 text-primary-500 focus:ring-primary-500 dark:text-primary-300">
            <span>I accept the <a href="{{ route('terms') }}" class="font-semibold text-primary-600 hover:underline dark:text-primary-300">Terms and School Rules</a>.</span>
        </label>
        <x-input-error :messages="$errors->get('terms')" class="mt-2" />
        <button type="submit" class="mt-6 w-full rounded-xl bg-primary-500 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-100 transition hover:bg-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
            Create account
        </button>
        <p class="mt-5 text-center text-sm text-slate-500 dark:text-slate-400">
            Already registered? <a href="{{ route('login') }}" class="font-semibold text-primary-600 hover:underline dark:text-primary-300">Sign in</a>
        </p>
        </div>
    </form>
</x-guest-layout>
