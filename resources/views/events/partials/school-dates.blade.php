{{-- Holidays, exam weeks and days without classes: this month's, or the next few. Administrators add and remove them here. --}}
@php $listed = $schoolDates->isNotEmpty() ? $schoolDates : $nextDates; @endphp
<section class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900" data-school-dates>
    <h2 class="font-bold">{{ $schoolDates->isNotEmpty() ? 'School dates in '.$current->format('F') : 'Coming up at school' }}</h2>
    @if($listed->isEmpty())
        <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">No holidays or exam weeks on the calendar yet.</p>
    @else
        <ul class="mt-3 space-y-2">
            @foreach($listed as $schoolDate)
                <li class="flex items-start gap-2">
                    <span class="mt-0.5 shrink-0 rounded-md px-1.5 py-0.5 text-[11px] font-bold {{ $schoolDate->kindClass() }}">{{ $schoolDate->kindLabel() }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold">{{ $schoolDate->title }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $schoolDate->rangeLabel() }}</p>
                    </div>
                    @if(auth()->user()->isAdmin())
                        <form method="POST" action="{{ route('admin.school-dates.destroy', $schoolDate) }}" data-confirm="Remove “{{ $schoolDate->title }}” from the calendar?">
                            @csrf @method('DELETE')
                            <button class="grid h-7 w-7 place-items-center rounded-md text-slate-500 hover:bg-rose-50 hover:text-rose-600 dark:text-slate-400 dark:hover:bg-rose-500/10 dark:hover:text-rose-300" aria-label="Remove {{ $schoolDate->title }}"><x-icon name="trash" class="h-4 w-4" /></button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if(auth()->user()->isAdmin())
        <details class="mt-4 border-t border-slate-100 pt-3 dark:border-slate-800" @if($errors->hasAny(['title', 'kind', 'starts_on', 'ends_on'])) open @endif>
            <summary class="cursor-pointer text-sm font-semibold text-primary-700 dark:text-primary-300">Add a holiday or exam week</summary>
            <form method="POST" action="{{ route('admin.school-dates.store') }}" class="mt-3 space-y-2" data-school-date-form>
                @csrf
                <input name="title" required maxlength="120" value="{{ old('title') }}" aria-label="Name" placeholder="Name, like “Christmas break”" class="w-full rounded-lg border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800">
                <select name="kind" aria-label="Kind" class="w-full rounded-lg border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800">
                    @foreach(\App\Models\SchoolDate::KINDS as $value => $kind)
                        <option value="{{ $value }}" @selected(old('kind') === $value)>{{ $kind['label'] }}</option>
                    @endforeach
                </select>
                <div class="grid grid-cols-2 gap-2">
                    <label class="text-xs font-semibold">From<input type="date" name="starts_on" required value="{{ old('starts_on') }}" class="mt-1 w-full rounded-lg border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800"></label>
                    <label class="text-xs font-semibold">To <span class="font-normal text-slate-500 dark:text-slate-400">(optional)</span><input type="date" name="ends_on" value="{{ old('ends_on') }}" class="mt-1 w-full rounded-lg border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800"></label>
                </div>
                @foreach(['title', 'kind', 'starts_on', 'ends_on'] as $field)
                    @error($field)<p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
                @endforeach
                <button class="w-full rounded-lg bg-primary-500 px-3 py-2 text-sm font-bold text-white hover:bg-primary-600">Add to calendar</button>
            </form>
        </details>
    @endif
</section>
