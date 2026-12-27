<section id="profile" class="scroll-mt-24 rounded-2xl bg-white p-5 shadow-sm sm:p-6 dark:bg-slate-900">
    <header>
        <h2 class="text-lg font-bold">Profile</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">This is what classmates see on your profile and next to your posts.</p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-5 space-y-5">
        @csrf
        @method('patch')

        {{-- Cover and profile photo: click either one to pick a new picture and see it before saving. --}}
        <div>
            <div class="relative">
                <div class="h-32 overflow-hidden rounded-xl bg-gradient-to-r from-indigo-100 to-teal-100 sm:h-40 dark:from-indigo-950 dark:to-teal-950">
                    @if($user->cover)
                        <img data-preview="cover" src="{{ \App\Support\Media::url($user->cover) }}" alt="" class="h-full w-full object-cover">
                    @else
                        <img data-preview="cover" alt="" class="hidden h-full w-full object-cover">
                    @endif
                </div>
                <label class="absolute right-3 top-3 inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-white/90 px-3 py-1.5 text-xs font-semibold text-slate-800 shadow hover:bg-white focus-within:ring-2 focus-within:ring-primary-500">
                    <x-icon name="photo" class="h-4 w-4" />Change cover
                    <input id="cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" data-image-preview="cover" data-max-kb="2048">
                </label>
                <label class="group absolute -bottom-10 left-5 cursor-pointer rounded-full ring-4 ring-white focus-within:ring-primary-500 dark:ring-slate-900">
                    <x-avatar :user="$user" size="xl" data-preview="avatar" data-preview-class="h-20 w-20 rounded-full object-cover" />
                    <span class="absolute bottom-0 right-0 grid h-7 w-7 place-items-center rounded-full bg-primary-500 text-white shadow ring-2 ring-white group-hover:bg-primary-600 dark:ring-slate-900" aria-hidden="true">
                        <x-icon name="camera" class="h-4 w-4" />
                    </span>
                    <span class="sr-only">Change profile photo</span>
                    <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" data-image-preview="avatar" data-max-kb="2048">
                </label>
            </div>
            {{-- The photo itself is clickable too; this is the obvious way in. It points at the same
                 input, so keyboard users still reach it through the photo. --}}
            <div class="mt-12 flex flex-wrap items-center gap-x-3 gap-y-2">
                <label for="avatar" class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"><x-icon name="camera" class="h-4 w-4" />{{ $user->avatar ? 'Change photo' : 'Add a photo' }}</label>
                <p class="text-xs text-slate-500 dark:text-slate-400">JPG, PNG or WebP, up to 2 MB. Location data is removed when you save.</p>
            </div>
            <x-input-error class="mt-2" :messages="$errors->get('avatar')" />
            <x-input-error class="mt-2" :messages="$errors->get('cover')" />
        </div>

        <div>
            <label for="name" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Name</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autocomplete="name" class="mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800">
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="grade" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Grade level</label>
                <input id="grade" name="grade" type="text" value="{{ old('grade', $user->grade) }}" placeholder="e.g. Grade 10" class="mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800">
                <x-input-error class="mt-2" :messages="$errors->get('grade')" />
            </div>
            <div>
                <label for="section" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Section</label>
                <input id="section" name="section" type="text" value="{{ old('section', $user->section) }}" placeholder="e.g. 10-B" class="mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800">
                <x-input-error class="mt-2" :messages="$errors->get('section')" />
            </div>
        </div>

        <div>
            <label for="bio" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Bio</label>
            <textarea id="bio" name="bio" rows="3" maxlength="1000" placeholder="A line about you: clubs, interests, what you're studying." class="mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800">{{ old('bio', $user->bio) }}</textarea>
            <x-input-error class="mt-2" :messages="$errors->get('bio')" />
        </div>

        <div>
            <label for="email" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username" class="mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800">
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <p class="mt-2 rounded-xl bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-500/10 dark:text-amber-200">
                    Your email address isn't verified yet.
                    <button form="send-verification" class="font-semibold underline hover:no-underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">Send the link again</button>
                </p>
            @endif
        </div>

        <div class="flex justify-end">
            <button type="submit" class="rounded-xl bg-primary-500 px-5 py-2.5 text-sm font-bold text-white hover:bg-primary-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">Save profile</button>
        </div>
    </form>
</section>
