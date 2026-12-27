<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every group's owner should also be a member (with the "owner" role), as when a group is
 * created in the app. Groups made by the old demo seeder lacked this, so their owner could not
 * post in them. Adds the missing rows and makes an existing row the owner's.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        foreach (DB::table('groups')->whereNull('deleted_at')->get(['id', 'owner_id']) as $group) {
            $row = DB::table('group_members')->where('group_id', $group->id)->where('user_id', $group->owner_id);
            if ($row->exists()) {
                $row->update(['role' => 'owner', 'status' => 'approved', 'updated_at' => $now]);
            } elseif (DB::table('users')->where('id', $group->owner_id)->exists()) {
                DB::table('group_members')->insert([
                    'group_id' => $group->id,
                    'user_id' => $group->owner_id,
                    'role' => 'owner',
                    'status' => 'approved',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Nothing to undo: the rows are correct data.
    }
};
