{{-- One to-do item: a tick box (a small form, so it works without JavaScript), its title and who did it. --}}
<li class="flex items-start gap-2 rounded-lg px-1 py-1.5 hover:bg-slate-50 dark:hover:bg-slate-800/60" data-task="{{ $task->id }}">
    <form method="POST" action="{{ route('groups.tasks.toggle', $task) }}" class="shrink-0">
        @csrf @method('PATCH')
        <button role="checkbox" aria-checked="{{ $task->isDone() ? 'true' : 'false' }}" aria-label="{{ $task->isDone() ? 'Put back on the list: ' : 'Mark as done: ' }}{{ $task->title }}"
                class="mt-0.5 grid h-5 w-5 place-items-center rounded-md border-2 {{ $task->isDone() ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 hover:border-primary-500 dark:border-slate-600' }}">
            @if($task->isDone())<svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>@endif
        </button>
    </form>
    <div class="min-w-0 flex-1">
        <p class="break-words text-sm {{ $task->isDone() ? 'text-slate-500 line-through dark:text-slate-400' : '' }}">{{ $task->title }}</p>
        <p class="text-[11px] text-slate-500 dark:text-slate-400">
            @if($task->isDone())
                Done by {{ $task->done_by === auth()->id() ? 'you' : $task->finisher->name }} {{ $task->done_at->diffForHumans() }}
            @else
                @if($task->dueLabel())<span class="font-semibold {{ $task->isOverdue() ? 'text-rose-600 dark:text-rose-400' : ($task->due_on->isToday() ? 'text-amber-700 dark:text-amber-300' : '') }}">{{ $task->dueLabel() }}</span> · @endif
                Added by {{ $task->user_id === auth()->id() ? 'you' : $task->creator->name }}
            @endif
        </p>
    </div>
    @if($task->canBeDeletedBy(auth()->user(), $membership?->role))
        <form method="POST" action="{{ route('groups.tasks.destroy', $task) }}" data-confirm="Delete “{{ $task->title }}” from the to-do list?" class="shrink-0">
            @csrf @method('DELETE')
            <button class="grid h-7 w-7 place-items-center rounded-md text-slate-500 hover:bg-rose-50 dark:text-slate-400 hover:text-rose-600 dark:hover:bg-rose-500/10 dark:hover:text-rose-300" aria-label="Delete {{ $task->title }}"><x-icon name="trash" class="h-4 w-4" /></button>
        </form>
    @endif
</li>
