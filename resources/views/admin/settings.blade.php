<x-app-layout>
    <x-page title="Site settings" description="The school's name and logo, shown in the top bar, on the sign-in pages and in the browser tab." width="narrow">
        @php $alert = \App\Support\EmergencyAlert::current(); @endphp
        <section id="emergency-alert" class="mt-5 scroll-mt-24 rounded-2xl border border-rose-200 bg-white p-5 shadow-sm sm:p-6 dark:border-rose-500/30 dark:bg-slate-900" data-emergency-alert-settings>
            <h2 class="flex items-center gap-2 font-bold text-rose-700 dark:text-rose-300">Emergency alert</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">A red banner at the top of every page, for everyone, including the sign-in page. For example: “Classes are suspended today because of the typhoon. Stay safe at home.”</p>
            @if($alert)
                <div class="mt-4 rounded-xl bg-rose-50 p-3 text-sm dark:bg-rose-500/10">
                    <p class="font-semibold text-rose-800 dark:text-rose-200">Showing now: “{{ $alert['message'] }}”</p>
                    <p class="mt-0.5 text-xs text-rose-700 dark:text-rose-300">Posted {{ $alert['set_at']->diffForHumans() }}{{ $alert['by'] ? ' by '.$alert['by'] : '' }} · {{ $alert['until'] ? 'ends '.$alert['until']->format('D, M j, g:i A') : 'stays up until you take it down' }}</p>
                    <form method="POST" action="{{ route('admin.emergency-alert.destroy') }}" class="mt-3" data-confirm="Take the alert down for everyone?">
                        @csrf @method('DELETE')
                        <button class="rounded-lg bg-white px-3 py-2 text-xs font-bold text-rose-700 shadow-sm hover:bg-rose-100 dark:bg-slate-900 dark:text-rose-300 dark:hover:bg-slate-800">Take it down</button>
                    </form>
                </div>
            @endif
            <form method="POST" action="{{ route('admin.emergency-alert.store') }}" class="mt-4 space-y-3" data-confirm="Show this alert to everyone now?">
                @csrf
                <label for="alert-message" class="block text-sm font-semibold">{{ $alert ? 'Replace it with' : 'Message' }}</label>
                <textarea id="alert-message" name="message" rows="2" required maxlength="{{ \App\Support\EmergencyAlert::MAX_LENGTH }}" class="block w-full rounded-xl border-slate-200 text-sm focus:border-rose-500 focus:ring-rose-500 dark:border-slate-700 dark:bg-slate-800">{{ old('message') }}</textarea>
                <x-input-error :messages="$errors->get('message')" />
                <div class="flex flex-wrap items-end gap-3">
                    <label class="text-sm">
                        <span class="block font-semibold">Take it down at <span class="font-normal text-slate-500 dark:text-slate-400">(optional)</span></span>
                        <input type="datetime-local" name="until" value="{{ old('until') }}" class="mt-1 rounded-xl border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800">
                    </label>
                    <button class="ml-auto rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-rose-700">Show alert to everyone</button>
                </div>
                <x-input-error :messages="$errors->get('until')" />
            </form>
        </section>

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
