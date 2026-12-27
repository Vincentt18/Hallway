{{-- The fields shared by "Create group" and "Edit group". $group is null when creating. --}}
@php($input = 'mt-1 w-full rounded-xl border-slate-200 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-700 dark:bg-slate-800')
<div class="mt-5">
    <label for="name" class="text-sm font-semibold">Name</label>
    <input id="name" name="name" required maxlength="100" value="{{ old('name', $group?->name) }}" class="{{ $input }}">
    <x-input-error :messages="$errors->get('name')" class="mt-1" />
</div>
<div class="mt-4">
    <label for="description" class="text-sm font-semibold">Description</label>
    <textarea id="description" name="description" rows="4" maxlength="2000" class="{{ $input }}">{{ old('description', $group?->description) }}</textarea>
    <x-input-error :messages="$errors->get('description')" class="mt-1" />
</div>
<div class="mt-4 grid gap-4 sm:grid-cols-2">
    <div>
        <label for="type" class="text-sm font-semibold">Type</label>
        <select id="type" name="type" class="{{ $input }}">
            @foreach(['club' => 'Club', 'class' => 'Class', 'general' => 'General'] as $value => $label)
                <option value="{{ $value }}" @selected(old('type', $group?->type ?? 'club') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="sm:pt-6">
        <label class="flex items-center gap-2 text-sm font-semibold">
            <input type="checkbox" name="is_private" value="1" @checked(old('is_private', $group?->is_private)) class="rounded text-primary-500 dark:text-primary-300"> Private group
        </label>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Only approved members can see a private group's posts and files.</p>
        @if($group?->is_private && ($pendingCount ?? 0))
            <p class="mt-1 text-xs font-semibold text-primary-700 dark:text-primary-300">{{ $pendingCount === 1 ? '1 person is' : $pendingCount.' people are' }} waiting to join. Making the group public lets them in.</p>
        @endif
    </div>
</div>
