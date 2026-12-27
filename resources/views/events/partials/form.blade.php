{{-- The fields shared by "Create event" and "Edit event". $event is null when creating. --}}
@php
    $input = 'mt-1 w-full rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800';
    $value = fn (string $field, $fallback = null) => old($field, $fallback);
@endphp
<div class="mt-5 space-y-4">
    <div>
        <label for="title" class="text-sm font-semibold">Title</label>
        <input id="title" name="title" required maxlength="150" value="{{ $value('title', $event?->title) }}" class="{{ $input }}">
        <x-input-error :messages="$errors->get('title')" class="mt-1" />
    </div>
    <div>
        <label for="description" class="text-sm font-semibold">Description</label>
        <textarea id="description" name="description" rows="4" maxlength="5000" class="{{ $input }}">{{ $value('description', $event?->description) }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-1" />
    </div>
    <div>
        <label for="location" class="text-sm font-semibold">Location</label>
        <input id="location" name="location" maxlength="255" value="{{ $value('location', $event?->location) }}" placeholder="e.g. School gymnasium" class="{{ $input }}">
        <x-input-error :messages="$errors->get('location')" class="mt-1" />
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="starts_at" class="text-sm font-semibold">Starts</label>
            <input id="starts_at" type="datetime-local" name="starts_at" required value="{{ $value('starts_at', $event?->starts_at?->format('Y-m-d\TH:i')) }}" class="{{ $input }}">
            <x-input-error :messages="$errors->get('starts_at')" class="mt-1" />
        </div>
        <div>
            <label for="ends_at" class="text-sm font-semibold">Ends <span class="font-normal text-slate-500 dark:text-slate-400">(optional)</span></label>
            <input id="ends_at" type="datetime-local" name="ends_at" value="{{ $value('ends_at', $event?->ends_at?->format('Y-m-d\TH:i')) }}" class="{{ $input }}">
            <x-input-error :messages="$errors->get('ends_at')" class="mt-1" />
        </div>
    </div>
    <div>
        <label for="cover" class="text-sm font-semibold">{{ $event?->cover ? 'Replace cover image' : 'Cover image' }} <span class="font-normal text-slate-500 dark:text-slate-400">(optional, up to 2 MB)</span></label>
        <input id="cover" type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full text-sm">
        <x-input-error :messages="$errors->get('cover')" class="mt-1" />
        @if($event?->cover)
            <label class="mt-2 flex items-center gap-2 text-sm">
                <input type="checkbox" name="remove_cover" value="1" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500 dark:border-slate-600 dark:bg-slate-800 dark:text-rose-400">
                Remove the current cover image
            </label>
        @endif
    </div>
</div>
