{{-- Shared by "Post item" on the list and the edit page. $item is null for a new post. --}}
@php
    $input = 'mt-1 block w-full rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800';
    $label = 'block text-sm font-semibold text-slate-700 dark:text-slate-200';
    $status = old('status', $item?->status ?? 'lost');
@endphp
<div class="space-y-4">
    <fieldset>
        <legend class="{{ $label }}">Did you lose it or find it?</legend>
        <div class="mt-2 flex flex-wrap gap-2">
            @foreach(['lost' => 'I lost it', 'found' => 'I found it'] + ($item ? ['claimed' => 'Back with its owner'] : []) as $value => $text)
                <label class="cursor-pointer">
                    <input type="radio" name="status" value="{{ $value }}" @checked($status === $value) class="peer sr-only" required>
                    <span class="inline-block rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold peer-checked:border-primary-500 peer-checked:bg-primary-50 peer-checked:text-primary-700 peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500 dark:border-slate-700 dark:peer-checked:bg-primary-500/20 dark:peer-checked:text-primary-200">{{ $text }}</span>
                </label>
            @endforeach
        </div>
        <x-input-error class="mt-2" :messages="$errors->get('status')" />
    </fieldset>

    <div>
        <label for="lf-title" class="{{ $label }}">What is it?</label>
        <input id="lf-title" name="title" value="{{ old('title', $item?->title) }}" required maxlength="150" placeholder="e.g. Blue water bottle" class="{{ $input }}">
        <x-input-error class="mt-2" :messages="$errors->get('title')" />
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="lf-location" class="{{ $label }}">Where? <span class="font-normal text-slate-500 dark:text-slate-400">(optional)</span></label>
            <input id="lf-location" name="location" value="{{ old('location', $item?->location) }}" maxlength="255" placeholder="e.g. Library, 2nd floor" class="{{ $input }}">
            <x-input-error class="mt-2" :messages="$errors->get('location')" />
        </div>
        <div>
            <label for="lf-date" class="{{ $label }}">When? <span class="font-normal text-slate-500 dark:text-slate-400">(optional)</span></label>
            <input id="lf-date" type="date" name="happened_on" value="{{ old('happened_on', $item?->happened_on?->toDateString()) }}" max="{{ today()->toDateString() }}" class="{{ $input }}">
            <x-input-error class="mt-2" :messages="$errors->get('happened_on')" />
        </div>
    </div>

    <div>
        <label for="lf-description" class="{{ $label }}">Description</label>
        <textarea id="lf-description" name="description" required rows="3" maxlength="3000" placeholder="Colour, brand, stickers, what's inside. Leave out anything only the owner would know, so they can prove it's theirs." class="{{ $input }}">{{ old('description', $item?->description) }}</textarea>
        <x-input-error class="mt-2" :messages="$errors->get('description')" />
    </div>

    <fieldset>
        <legend class="{{ $label }}">Photo <span class="font-normal text-slate-500 dark:text-slate-400">(optional)</span></legend>
        <div class="mt-2 flex flex-wrap items-center gap-4">
            <div class="grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-xl bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                @if($item?->photo)
                    <img data-preview="lf-photo" src="{{ \App\Support\Media::url($item->photo) }}" alt="Current photo" class="h-full w-full object-cover">
                @else
                    <span data-preview="lf-photo" data-preview-class="h-full w-full object-cover"><x-icon name="photo" class="h-7 w-7" /></span>
                @endif
            </div>
            <div class="min-w-0 flex-1 space-y-2">
                <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold hover:bg-slate-50 focus-within:ring-2 focus-within:ring-primary-500 dark:border-slate-700 dark:hover:bg-slate-800">
                    <x-icon name="camera" class="h-4 w-4" />{{ $item?->photo ? 'Choose a new photo' : 'Add a photo' }}
                    <input id="lf-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" data-image-preview="lf-photo" data-max-kb="2048">
                </label>
                <p class="text-xs text-slate-500 dark:text-slate-400">JPG, PNG or WebP, up to 2 MB. Location data is removed when you save.</p>
                @if($item?->photo)
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_photo" value="1" class="rounded text-primary-500 dark:text-primary-300"> Remove the photo</label>
                @endif
            </div>
        </div>
        <x-input-error class="mt-2" :messages="$errors->get('photo')" />
    </fieldset>
</div>
