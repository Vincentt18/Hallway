<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\GroupMember;
use App\Models\SchoolGroup;
use App\Models\User;
use App\Notifications\GroupOwnershipNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Who owns a group, and what happens to it when its owner goes. Only teachers and
 * administrators can create groups, so only they can be handed one.
 */
class GroupHandover
{
    /** Approved members who could take the group over, longest-standing first. */
    public static function candidates(SchoolGroup $group): Collection
    {
        return $group->members()
            ->wherePivot('status', 'approved')
            ->where('users.id', '!=', $group->owner_id)
            ->whereIn('users.role', ['teacher', 'admin'])
            ->where('users.status', 'approved')
            ->orderBy('group_members.created_at')
            ->orderBy('users.id')
            ->get();
    }

    /**
     * Make $newOwner the owner. The previous owner stays in the group as a member.
     * $actor is whoever did it, or null when it happened because an account was deleted.
     */
    public static function transfer(SchoolGroup $group, User $newOwner, ?User $actor, bool $ownerLeft = false): void
    {
        $previousOwner = $group->owner;

        DB::transaction(function () use ($group, $newOwner) {
            GroupMember::where('group_id', $group->id)->where('user_id', $group->owner_id)->update(['role' => 'member']);
            GroupMember::updateOrCreate(
                ['group_id' => $group->id, 'user_id' => $newOwner->id],
                ['role' => 'owner', 'status' => 'approved'],
            );
            $group->update(['owner_id' => $newOwner->id]);
        });

        if ($actor?->id !== $newOwner->id) {
            $newOwner->notify(new GroupOwnershipNotification($group, $ownerLeft ? null : $previousOwner->name));
        }
        ActivityLog::create([
            'user_id' => $actor?->id,
            'action' => 'transferred_group',
            'subject_type' => SchoolGroup::class,
            'subject_id' => $group->id,
            'metadata' => ['to' => $newOwner->id, 'reason' => $ownerLeft ? 'owner_account_deleted' : 'handed_over'],
        ]);
    }

    /**
     * Before an account is deleted: give each group it owns to another teacher in the group,
     * or else to an administrator, so the group and its posts aren't lost for everyone.
     * Returns how many groups were handed over.
     */
    public static function handOverAll(User $leaving, ?User $actor = null): int
    {
        $count = 0;
        foreach (SchoolGroup::where('owner_id', $leaving->id)->get() as $group) {
            $successor = self::candidates($group)->first()
                ?? User::where('role', 'admin')->where('status', 'approved')->whereKeyNot($leaving->id)->orderBy('id')->first();
            if ($successor) {
                self::transfer($group, $successor, $actor, ownerLeft: true);
                $count++;
            }
        }

        return $count;
    }
}
