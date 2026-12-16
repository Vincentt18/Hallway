<?php

use App\Models\GroupMember;
use App\Models\Post;
use App\Models\SchoolGroup;
use App\Models\User;

test('group membership relations use the group id pivot column', function () {
    $member = User::factory()->create();
    $author = User::factory()->create();
    $group = SchoolGroup::create([
        'owner_id' => $author->id,
        'name' => 'Science Club',
        'type' => 'club',
    ]);

    GroupMember::create([
        'group_id' => $group->id,
        'user_id' => $member->id,
        'role' => 'member',
        'status' => 'approved',
    ]);
    $post = Post::create([
        'user_id' => $author->id,
        'group_id' => $group->id,
        'body' => 'Club update',
        'visibility' => 'group',
    ]);

    expect($member->groups()->whereKey($group->id)->exists())->toBeTrue()
        ->and($group->members()->whereKey($member->id)->exists())->toBeTrue()
        ->and(Post::visibleTo($member)->whereKey($post->id)->exists())->toBeTrue();
});
