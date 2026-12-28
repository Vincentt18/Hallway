<?php

namespace App\Models;

use Database\Factories\SchoolGroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SchoolGroup extends Model
{
    /** @use HasFactory<SchoolGroupFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'groups';

    protected $fillable = ['owner_id', 'name', 'description', 'cover', 'type', 'is_private', 'is_official', 'meeting_times'];

    protected function casts(): array
    {
        return ['is_private' => 'boolean', 'is_official' => 'boolean'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id')->withDefault(User::deletedPlaceholder(...));
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'group_members', 'group_id', 'user_id')
            ->withPivot(['role', 'status', 'officer_title'])
            ->withTimestamps();
    }

    /** Approved members with an officer title, like "President" (shown in the clubs directory). */
    public function officers(): BelongsToMany
    {
        return $this->members()->wherePivot('status', 'approved')->wherePivotNotNull('officer_title')->orderBy('group_members.created_at');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'group_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(GroupFile::class, 'group_id');
    }

    /** The shared to-do list. */
    public function tasks(): HasMany
    {
        return $this->hasMany(GroupTask::class, 'group_id');
    }

    /** The group's owner, and administrators, may edit or delete it. */
    public function canBeManagedBy(User $user): bool
    {
        return $this->owner_id === $user->id || $user->isAdmin();
    }
}
