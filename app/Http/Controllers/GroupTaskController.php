<?php

namespace App\Http\Controllers;

use App\Models\BannedWord;
use App\Models\GroupMember;
use App\Models\GroupTask;
use App\Models\SchoolGroup;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * A group's shared to-do list. Any approved member can add a task and tick any task off (or
 * back on); people delete their own tasks, and the group's owner and moderators any task.
 */
class GroupTaskController extends Controller
{
    /** Open tasks a group can have at once, so the list stays a to-do list. */
    public const MAX_OPEN = 50;

    public function store(Request $request, SchoolGroup $group): RedirectResponse
    {
        $this->memberRole($request->user(), $group);
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'due_on' => ['nullable', 'date', 'after_or_equal:'.today()->subYear()->toDateString(), 'before_or_equal:'.today()->addYears(2)->toDateString()],
        ], [
            'title.required' => 'Write what needs doing.',
        ]);
        $title = trim($validated['title']);
        if (BannedWord::detect($title)?->severity === 'block') {
            throw ValidationException::withMessages(['title' => 'This task contains language that is not allowed.']);
        }
        if (GroupTask::where('group_id', $group->id)->whereNull('done_at')->count() >= self::MAX_OPEN) {
            throw ValidationException::withMessages(['title' => 'This list already has '.self::MAX_OPEN.' open tasks. Tick some off first.']);
        }

        GroupTask::create([
            'group_id' => $group->id,
            'user_id' => $request->user()->id,
            'title' => $title,
            'due_on' => $validated['due_on'] ?? null,
        ]);

        return redirect()->to(route('groups.show', $group).'#tasks')->with('status', 'Added "'.$title.'" to the to-do list.');
    }

    /** Ticks a task off, or puts it back on the list. */
    public function toggle(Request $request, GroupTask $task): RedirectResponse
    {
        $group = $task->group;
        abort_unless($group, 404);
        $this->memberRole($request->user(), $group);
        $done = ! $task->isDone();
        $task->update([
            'done_at' => $done ? now() : null,
            'done_by' => $done ? $request->user()->id : null,
        ]);

        return redirect()->to(route('groups.show', $group).'#tasks')
            ->with('status', $done ? 'Ticked off "'.$task->title.'".' : '"'.$task->title.'" is back on the list.');
    }

    public function destroy(Request $request, GroupTask $task): RedirectResponse
    {
        $group = $task->group;
        abort_unless($group, 404);
        $role = $this->memberRole($request->user(), $group, allowManagers: true);
        abort_unless($task->canBeDeletedBy($request->user(), $role), 403);
        $task->delete();

        return redirect()->to(route('groups.show', $group).'#tasks')->with('status', 'Deleted "'.$task->title.'".');
    }

    /**
     * The user's role in the group. Only approved members use the list; administrators who
     * manage every group may also delete tasks without joining.
     */
    private function memberRole(User $user, SchoolGroup $group, bool $allowManagers = false): ?string
    {
        $membership = GroupMember::where('group_id', $group->id)->where('user_id', $user->id)->where('status', 'approved')->first();
        abort_unless($membership || ($allowManagers && $group->canBeManagedBy($user)), 403, 'Join the group to use its to-do list.');

        return $membership?->role;
    }
}
