<x-app-layout>
    <div class="mx-auto max-w-5xl">
        <span class="text-xs font-bold text-primary-600">ADMINISTRATION</span>
        <h1 class="mt-1 text-2xl font-bold">Flagged wording</h1>
        <p class="mt-1 text-sm text-slate-500">Posts and comments that used a word set to “warn”. They stay visible until you remove them.</p>

        @if(session('status'))
            <div class="mt-4 rounded-xl bg-teal-50 px-4 py-3 text-sm text-teal-700">{{ session('status') }}</div>
        @endif

        <nav class="mt-5 flex gap-2 text-sm">
            @foreach(['open' => 'Waiting', 'kept' => 'Kept', 'removed' => 'Removed', 'all' => 'All'] as $value => $label)
                <a href="{{ route('admin.flags', ['status' => $value]) }}"
                   class="rounded-full px-3 py-1 font-semibold {{ $status === $value ? 'bg-primary-500 text-white' : 'bg-white text-slate-600 dark:bg-slate-900 dark:text-slate-300' }}">{{ $label }}</a>
            @endforeach
        </nav>

        <div class="mt-5 space-y-3">
            @forelse($flags as $flag)
                @php
                    $content = $flag->flaggable;
                    $type = class_basename($flag->flaggable_type);
                    // Escape first, then wrap the flagged word, so user text can never inject HTML.
                    $highlighted = $content
                        ? preg_replace('/\b('.preg_quote(e($flag->word), '/').')\b/i', '<mark class="rounded bg-amber-200 px-0.5 text-slate-900">$1</mark>', e($content->body ?? ''))
                        : null;
                @endphp
                <article class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900" data-flag="{{ $flag->id }}">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 font-bold dark:bg-slate-800">{{ $type }}</span>
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 font-bold text-amber-800">“{{ $flag->word }}”</span>
                                <span class="text-slate-400">{{ $flag->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="mt-2 text-sm font-semibold">
                                @if($flag->author)
                                    <a href="{{ route('profile.show', $flag->author) }}" class="hover:text-primary-600">{{ $flag->author->name }}</a>
                                @else
                                    Deleted user
                                @endif
                            </p>
                            @if($content)
                                <p class="mt-2 whitespace-pre-wrap break-words text-sm leading-6 text-slate-700 dark:text-slate-200">{!! $highlighted !!}</p>
                            @else
                                <p class="mt-2 text-sm italic text-slate-400">This content has already been deleted.</p>
                            @endif
                            @if($flag->status !== 'open')
                                <p class="mt-3 text-xs text-slate-400">{{ ucfirst($flag->status) }} by {{ $flag->reviewer?->name ?? 'a former admin' }} {{ $flag->reviewed_at?->diffForHumans() }}</p>
                            @endif
                        </div>

                        @if($flag->status === 'open')
                            <form method="POST" action="{{ route('admin.flags.update', $flag) }}" class="grid gap-2 text-xs">
                                @csrf @method('PATCH')
                                <label class="flex items-center gap-2 text-slate-600 dark:text-slate-300">
                                    <input type="checkbox" name="warn_author" value="1" class="rounded border-slate-300"> Warn the author
                                </label>
                                <div class="flex gap-2">
                                    <button name="decision" value="keep" class="rounded-lg bg-slate-100 px-3 py-2 font-bold dark:bg-slate-800">Keep</button>
                                    <button name="decision" value="remove" class="rounded-lg bg-rose-500 px-3 py-2 font-bold text-white">{{ $content ? 'Remove' : 'Close' }}</button>
                                </div>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-2xl bg-white p-8 text-center text-sm text-slate-500 dark:bg-slate-900">Nothing here.</div>
            @endforelse
        </div>

        <div class="mt-5">{{ $flags->links() }}</div>
    </div>
</x-app-layout>
