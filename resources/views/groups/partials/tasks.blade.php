{{-- The group's shared to-do list (GroupTaskController). Members only. --}}
<section id="tasks" class="scroll-mt-24 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900" data-group-tasks>
    <div class="flex items-center justify-between gap-2">
        <h2 class="font-bold">To-do list</h2>
        @if($openTasks->isNotEmpty())
            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $openTasks->count() }} to do</span>
        @endif
    </div>

    <form method="POST" action="{{ route('groups.tasks.store', $group) }}" class="mt-3 space-y-2">
        @csrf
        <input name="title" required maxlength="200" value="{{ old('title') }}" aria-label="New task" placeholder="Add a task, like “Finish slides”"
               class="w-full rounded-lg border-slate-200 text-sm dark:border-slate-700 dark:bg-slate-800">
        <div class="flex items-center gap-2">
            <label class="flex min-w-0 flex-1 items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
                <span class="shrink-0">Due</span>
                <input type="date" name="due_on" value="{{ old('due_on') }}" aria-label="Due date (optional)"
                       class="min-w-0 flex-1 rounded-lg border-slate-200 py-1 text-xs dark:border-slate-700 dark:bg-slate-800">
            </label>
            <button class="shrink-0 rounded-lg bg-primary-500 px-3 py-1.5 text-xs font-bold text-white hover:bg-primary-600">Add</button>
        </div>
        @error('title')<p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
        @error('due_on')<p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>@enderror
    </form>

    @if($openTasks->isEmpty() && $doneTasks->isEmpty())
        <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">Nothing to do yet. Add what the group needs to get done, and tick it off when it's finished.</p>
    @else
        <ul class="mt-3 space-y-1" aria-label="Tasks to do">
            @forelse($openTasks as $task)
                @include('groups.partials.task', ['task' => $task])
            @empty
                <li class="rounded-lg bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">All done. Nice work!</li>
            @endforelse
        </ul>
        @if($doneTasks->isNotEmpty())
            <details class="mt-3">
                <summary class="cursor-pointer text-xs font-semibold text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">Recently done ({{ $doneTasks->count() }})</summary>
                <ul class="mt-2 space-y-1" aria-label="Recently done">
                    @foreach($doneTasks as $task)
                        @include('groups.partials.task', ['task' => $task])
                    @endforeach
                </ul>
            </details>
        @endif
    @endif
</section>
