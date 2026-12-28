<?php

namespace App\Http\Controllers;

use App\Http\Requests\SchoolGroup\StoreGroupRequest;
use App\Models\ActivityLog;
use App\Models\GroupFile;
use App\Models\GroupMember;
use App\Models\GroupTask;
use App\Models\SchoolGroup;
use App\Models\User;
use App\Notifications\GroupDeletedNotification;
use App\Support\GroupHandover;
use App\Support\ImageSanitizer;
use App\Support\Like;
use App\Support\Media;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SchoolGroupController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->string('q'));
        $memberships = GroupMember::where('user_id', $user->id)->pluck('status', 'group_id');
        $joinedIds = $memberships->filter(fn ($status) => $status === 'approved')->keys();
        $pendingIds = $memberships->filter(fn ($status) => $status === 'pending')->keys();

        // Each card shows a few members' faces and how busy the group has been lately.
        $forCards = fn ($query) => $query
            ->withCount([
                'members' => fn ($members) => $members->where('group_members.status', 'approved'),
                'posts as recent_posts_count' => fn ($posts) => $posts->where('created_at', '>=', now()->subWeek()),
            ])
            ->with(['members' => fn ($members) => $members->wherePivot('status', 'approved')->latest('group_members.created_at')->limit(3)]);

        // Searching looks through every group; otherwise the user's own groups come first.
        $myGroups = $search === ''
            ? SchoolGroup::whereIn('id', $joinedIds)->tap($forCards)->orderBy('name')->get()
            : collect();
        $groups = SchoolGroup::query()
            ->tap($forCards)
            ->when($search !== '', fn ($query) => Like::contains($query, 'name', $search))
            ->when($search === '', fn ($query) => $query->whereNotIn('id', $joinedIds))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('groups.index', compact('groups', 'myGroups', 'joinedIds', 'pendingIds', 'search'));
    }

    public function create(): View
    {
        abort_unless(in_array(request()->user()->role, ['admin', 'teacher'], true), 403);

        return view('groups.create');
    }

    public function store(StoreGroupRequest $request): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['admin', 'teacher'], true), 403);
        $group = SchoolGroup::create([
            ...$request->safe()->except('is_official'),
            'owner_id' => $request->user()->id,
            'is_private' => $request->boolean('is_private'),
            // Only administrators list a group in the clubs directory as an official club.
            'is_official' => $request->user()->isAdmin() && $request->boolean('is_official'),
        ]);
        GroupMember::create([
            'group_id' => $group->id,
            'user_id' => $request->user()->id,
            'role' => 'owner',
            'status' => 'approved',
        ]);

        return redirect()->route('groups.show', $group)->with('status', 'Group created.');
    }

    public function show(Request $request, SchoolGroup $group): View
    {
        $membership = $group->members()->wherePivot('user_id', $request->user()->id)->first()?->pivot;
        abort_if($group->is_private && (! $membership || $membership->status !== 'approved'), 403);

        $posts = $group->posts()
            ->visibleTo($request->user())
            ->forCards($request->user())
            ->latest()
            ->paginate(10);
        $members = $group->members()->withPivot(['role', 'status'])->wherePivot('status', 'approved')->get();
        $files = $group->files()->with('uploader:id,name,deleted_at')->latest()->get();
        $pendingMembers = $group->members()
            ->withPivot(['role', 'status'])
            ->wherePivot('status', 'pending')
            ->get();

        $canPost = $membership && $membership->status === 'approved';
        $canManageFiles = $group->canBeManagedBy($request->user()) || ($canPost && $membership->role === 'moderator');

        // The shared to-do list, for members: what's still open, then the last few ticked off.
        $openTasks = $canPost ? $group->tasks()->openFirst()->with('creator:id,name,deleted_at')->get() : collect();
        $doneTasks = $canPost
            ? $group->tasks()->whereNotNull('done_at')->with('finisher:id,name,deleted_at')->latest('done_at')->limit(GroupTask::DONE_SHOWN)->get()
            : collect();

        $openTasks->concat($doneTasks)->each->setRelation('group', $group);

        return view('groups.show', compact('group', 'posts', 'members', 'files', 'membership', 'pendingMembers', 'canPost', 'canManageFiles', 'openTasks', 'doneTasks'));
    }

    public function edit(Request $request, SchoolGroup $group): View
    {
        abort_unless($group->canBeManagedBy($request->user()), 403);
        $group->loadCount(['members', 'posts', 'files']);
        $candidates = GroupHandover::candidates($group);
        $pendingCount = GroupMember::where('group_id', $group->id)->where('status', 'pending')->count();
        $members = $group->members()->wherePivot('status', 'approved')->orderBy('name')->get();

        return view('groups.edit', compact('group', 'candidates', 'pendingCount', 'members'));
    }

    /**
     * Gives an approved member an officer title ("President", "Secretary"), shown on the group
     * and in the clubs directory, or takes it away (an empty title).
     */
    public function officer(Request $request, SchoolGroup $group): RedirectResponse
    {
        abort_unless($group->canBeManagedBy($request->user()), 403);
        $validated = $request->validate([
            'member_id' => ['required', 'integer'],
            'officer_title' => ['nullable', 'string', 'max:50'],
        ], ['member_id.required' => 'Choose a member.']);
        $membership = GroupMember::where('group_id', $group->id)->where('user_id', $validated['member_id'])->where('status', 'approved')->first();
        if (! $membership) {
            return back()->withErrors(['member_id' => 'Choose someone who is a member of the group.']);
        }
        $title = trim((string) ($validated['officer_title'] ?? '')) ?: null;
        $membership->update(['officer_title' => $title]);
        $name = User::find($membership->user_id)?->name ?? 'They';

        return redirect()->to(route('groups.edit', $group).'#officers')
            ->with('status', $title ? $name.' is now '.$title.'.' : $name.' is no longer an officer.');
    }

    /** Hand the group to another teacher or administrator in it. */
    public function transfer(Request $request, SchoolGroup $group): RedirectResponse
    {
        abort_unless($group->canBeManagedBy($request->user()), 403);
        $candidates = GroupHandover::candidates($group);
        $validated = $request->validate([
            'new_owner_id' => ['required', 'integer', function (string $attribute, mixed $value, \Closure $fail) use ($candidates) {
                if (! $candidates->contains('id', (int) $value)) {
                    $fail('Choose a teacher or administrator who is a member of this group.');
                }
            }],
        ]);
        $newOwner = $candidates->firstWhere('id', (int) $validated['new_owner_id']);
        GroupHandover::transfer($group, $newOwner, $request->user());

        return redirect()->route('groups.show', $group)->with('status', $newOwner->name.' now owns this group.');
    }

    public function update(StoreGroupRequest $request, SchoolGroup $group): RedirectResponse
    {
        abort_unless($group->canBeManagedBy($request->user()), 403);
        $wasPrivate = $group->is_private;
        $group->update([
            ...$request->safe()->except('is_official'),
            'is_private' => $request->boolean('is_private'),
            'is_official' => $request->user()->isAdmin() ? $request->boolean('is_official') : $group->is_official,
        ]);
        $this->log($request, 'updated_group', $group);

        // A public group needs no approval, so anyone still waiting to join a group that has
        // just become public is let in rather than left waiting for a request nobody reviews.
        $approved = 0;
        if ($wasPrivate && ! $group->is_private) {
            $approved = GroupMember::where('group_id', $group->id)->where('status', 'pending')
                ->update(['status' => 'approved', 'updated_at' => now()]);
        }

        return redirect()->route('groups.show', $group)->with('status', $approved
            ? 'Group updated. It is public now, so the '.$approved.' '.Str::plural('person', $approved).' waiting to join '.($approved === 1 ? 'was' : 'were').' let in.'
            : 'Group updated.');
    }

    /**
     * Deletes the group (soft-deleted, so an administrator can still recover it from the
     * database). Its posts disappear from every feed with it. The owner must type the group's
     * name, because this removes everyone's posts and files from view at once.
     */
    public function destroy(Request $request, SchoolGroup $group): RedirectResponse
    {
        abort_unless($group->canBeManagedBy($request->user()), 403);
        $request->validate([
            'confirm_name' => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail) use ($group) {
                if (mb_strtolower(trim($value)) !== mb_strtolower(trim($group->name))) {
                    $fail('Type the group\'s name exactly to delete it.');
                }
            }],
        ]);

        $members = $group->members()
            ->wherePivot('status', 'approved')
            ->where('users.id', '!=', $request->user()->id)
            ->get();
        Notification::send($members, new GroupDeletedNotification($group->name));
        $group->delete();
        $this->log($request, 'deleted_group', $group);

        return redirect()->route('groups.index')->with('status', '"'.$group->name.'" was deleted.');
    }

    public function join(Request $request, SchoolGroup $group): JsonResponse
    {
        $exists = $group->members()->wherePivot('user_id', $request->user()->id)->exists();
        if ($exists) {
            return response()->json(['ok' => false, 'message' => 'Already joined or pending.'], 422);
        }
        $status = $group->is_private ? 'pending' : 'approved';
        GroupMember::create([
            'group_id' => $group->id,
            'user_id' => $request->user()->id,
            'role' => 'member',
            'status' => $status,
        ]);

        return response()->json(['ok' => true, 'status' => $status]);
    }

    public function leave(Request $request, SchoolGroup $group): JsonResponse|RedirectResponse
    {
        if ($request->user()->id === $group->owner_id) {
            $message = 'You own this group. Hand it to another teacher in Edit group before you leave.';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $message], 422)
                : back()->with('error', $message);
        }
        $group->members()->detach($request->user()->id);

        return $request->expectsJson()
            ? response()->json(['ok' => true])
            : redirect()->route('groups.index')->with('status', 'You left "'.$group->name.'".');
    }

    public function approveMember(Request $request, SchoolGroup $group, User $member): RedirectResponse
    {
        $owner = $group->members()
            ->wherePivot('user_id', $request->user()->id)
            ->wherePivotIn('role', ['owner', 'moderator'])
            ->exists();
        abort_unless($owner || $request->user()->isAdmin(), 403);

        $membership = $group->members()->wherePivot('user_id', $member->id)->first();
        abort_if(! $membership, 404);

        $group->members()->updateExistingPivot($member->id, ['status' => 'approved']);

        return back()->with('status', 'Join request approved.');
    }

    public function rejectMember(Request $request, SchoolGroup $group, User $member): RedirectResponse
    {
        $owner = $group->members()
            ->wherePivot('user_id', $request->user()->id)
            ->wherePivotIn('role', ['owner', 'moderator'])
            ->exists();
        abort_unless($owner || $request->user()->isAdmin(), 403);

        $membership = $group->members()
            ->wherePivot('user_id', $member->id)
            ->first()?->pivot;
        abort_unless(
            $membership
                && $membership->status === 'pending'
                && $membership->role === 'member'
                && $member->id !== $group->owner_id,
            422,
            'Only pending member requests can be rejected.',
        );

        $group->members()->wherePivot('status', 'pending')->detach($member->id);

        return back()->with('status', 'Join request declined.');
    }

    public function upload(Request $request, SchoolGroup $group, ImageSanitizer $images): RedirectResponse
    {
        $membership = $group->members()->wherePivot('user_id', $request->user()->id)->wherePivot('status', 'approved')->first();
        abort_unless($membership, 403);
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,docx,jpg,jpeg,png,webp', 'max:'.Uploads::groupFileKb()],
        ]);
        $file = $validated['file'];
        // Photos shared as files keep their full size but lose their location data.
        $path = in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)
            ? $images->store($file, 'group-files', Media::privateDisk(), 'file', maxDimension: null)
            : $file->store('group-files', Media::privateDisk());
        $group->files()->create([
            'uploaded_by' => $request->user()->id,
            'name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'size' => Storage::disk(Media::privateDisk())->size($path),
        ]);

        return back()->with('status', 'File uploaded.');
    }

    public function downloadFile(Request $request, GroupFile $file)
    {
        // Members download the group's files; administrators can also open one that was reported.
        $member = $file->group_id && $request->user()->groups()->wherePivot('group_id', $file->group_id)->wherePivot('status', 'approved')->exists();
        abort_unless($member || $request->user()->role === 'admin', 403);

        return Media::respond(Media::privateDisk(), $file->path, $file->name);
    }

    /**
     * Removes a shared file, from the list and from the disk. The person who uploaded it can
     * delete it, and so can the group's owner, its moderators and administrators.
     */
    public function deleteFile(Request $request, GroupFile $file): RedirectResponse
    {
        $group = SchoolGroup::findOrFail($file->group_id);
        abort_unless($file->canBeDeletedBy($request->user(), $group), 403);

        $file->delete(); // and from storage (MediaCleanup)
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'deleted_group_file',
            'subject_type' => SchoolGroup::class,
            'subject_id' => $group->id,
            'metadata' => ['file' => $file->name, 'uploaded_by' => $file->uploaded_by],
        ]);

        return back()->with('status', 'Deleted "'.$file->name.'".');
    }

    private function log(Request $request, string $action, SchoolGroup $group): void
    {
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => SchoolGroup::class,
            'subject_id' => $group->id,
        ]);
    }
}
