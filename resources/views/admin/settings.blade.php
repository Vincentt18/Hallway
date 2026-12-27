<x-app-layout>
    <x-page title="Site settings" description="The school's name and logo, shown in the top bar, on the sign-in pages and in the browser tab." width="narrow">
        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="mt-5 flex flex-col gap-6 rounded-2xl bg-white p-5 shadow-sm sm:p-6 dark:bg-slate-900">
            @csrf
            @method('PATCH')

            <div>
                <label for="school_name" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">School name</label>
                <input id="school_name" name="school_name" value="{{ old('school_name', $settings['school_name'] ?? '') }}" required maxlength="150" class="mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800">
                <x-input-error class="mt-2" :messages="$errors->get('school_name')" />
            </div>

            <fieldset>
                <legend class="text-sm font-semibold text-slate-700 dark:text-slate-200">Logo</legend>
                <div class="mt-2 flex flex-wrap items-center gap-4">
                    <div class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-2xl bg-slate-100 dark:bg-slate-800">
                        @if(! empty($settings['logo']))
                            <img data-preview="logo" src="{{ \App\Support\Media::url($settings['logo']) }}" alt="Current logo" class="h-full w-full object-cover">
                        @else
                            <span data-preview="logo" data-preview-class="h-full w-full object-cover" class="text-2xl font-bold text-primary-700 dark:text-primary-300">{{ \App\Support\Branding::initial() }}</span>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1 space-y-2">
                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold hover:bg-slate-50 focus-within:ring-2 focus-within:ring-primary-500 dark:border-slate-700 dark:hover:bg-slate-800">
                            <x-icon name="photo" class="h-4 w-4" />{{ empty($settings['logo']) ? 'Choose a logo' : 'Choose a new logo' }}
                            <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" data-image-preview="logo" data-max-kb="2048">
                        </label>
                        <p class="text-xs text-slate-500 dark:text-slate-400">A square picture works best. JPG, PNG or WebP, up to 2 MB. You'll see it here before you save.</p>
                        @if(! empty($settings['logo']))
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="remove_logo" value="1" class="rounded text-primary-500 dark:text-primary-300"> Remove the logo and show the letter {{ \App\Support\Branding::initial() }} instead
                            </label>
                        @endif
                    </div>
                </div>
                <x-input-error class="mt-2" :messages="$errors->get('logo')" />
            </fieldset>

            <div class="flex justify-end border-t border-slate-100 pt-5 dark:border-slate-800">
                <button class="rounded-xl bg-primary-500 px-5 py-2.5 text-sm font-bold text-white hover:bg-primary-600">Save settings</button>
            </div>
        </form>
    </x-page>
</x-app-layout>
