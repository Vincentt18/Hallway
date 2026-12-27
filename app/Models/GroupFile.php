<?php

namespace App\Models;

use Database\Factories\GroupFileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupFile extends Model
{
    /** @use HasFactory<GroupFileFactory> */
    use HasFactory;

    protected $fillable = ['group_id', 'uploaded_by', 'name', 'path', 'mime_type', 'size'];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withDefault(User::deletedPlaceholder(...));
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(SchoolGroup::class, 'group_id');
    }

    /**
     * The uploader can remove their own file; the group's owner, its moderators and
     * administrators can remove any file in it.
     */
    public function canBeDeletedBy(User $user, SchoolGroup $group): bool
    {
        return $this->uploaded_by === $user->id
            || $group->canBeManagedBy($user)
            || GroupMember::where('group_id', $group->id)->where('user_id', $user->id)
                ->where('role', 'moderator')->where('status', 'approved')->exists();
    }
}
