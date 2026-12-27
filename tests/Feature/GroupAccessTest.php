<?php

use App\Models\GroupMember;
use App\Models\Like;
use App\Models\Post;
use App\Models\SchoolGroup;
use App\Models\User;

test('moderators cannot reject group owners or other moderators', function () {
    $owner = User::factory()->create(['role' => 'teacher']);
    $moderator = User::factory()->create();
    $otherModerator = User::factory()->create();
    $group = SchoolGroup::create([
        'owner_id' => $owner->id,
        'name' => 'Science Club',
        'type' => 'club',
    ]);

    foreach ([
        [$owner, 'owner'],
        [$moderator, 'moderator'],
        [$otherModerator, 'moderator'],
    ] as [$member, $role]) {
        GroupMember::create([
            'group_id' => $group->id,
            'user_id' => $member->id,
            'role' => $role,
            'status' => 'approved',
        ]);
    }

    $this->actingAs($moderator)
        ->delete(route('groups.members.reject', [$group, $owner]))
        ->assertUnprocessable();

    $this->delete(route('groups.members.reject', [$group, $otherModerator]))
        ->assertUnprocessable();

    $this->assertDatabaseHas('group_members', ['group_id' => $group->id, 'user_id' => $owner->id]);
    $this->assertDatabaseHas('group_members', ['group_id' => $group->id, 'user_id' => $otherModerator->id]);
});

test('moderators can reject pending member requests but not remove existing members', function () {
    $owner = User::factory()->create(['role' => 'teacher']);
    $moderator = User::factory()->create();
    $pending = User::factory()->create();
    $member = User::factory()->create();
    $group = SchoolGroup::create([
        'owner_id' => $owner->id,
        'name' => 'Science Club',
        'type' => 'club',
    ]);

    foreach ([
        [$owner, 'owner', 'approved'],
        [$moderator, 'moderator', 'approved'],
        [$pending, 'member', 'pending'],
        [$member, 'member', 'approved'],
    ] as [$user, $role, $status]) {
        GroupMember::create([
            'group_id' => $group->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => $status,
        ]);
    }

    $this->actingAs($moderator)
        ->delete(route('groups.members.reject', [$group, $member]))
        ->assertUnprocessable();

    $this->delete(route('groups.members.reject', [$group, $pending]))
        ->assertRedirect();

    $this->assertDatabaseHas('group_members', ['group_id' => $group->id, 'user_id' => $member->id]);
    $this->assertDatabaseMissing('group_members', ['group_id' => $group->id, 'user_id' => $pending->id]);
});

test('public group pages hide members-only posts from nonmembers', function () {
    $owner = User::factory()->create(['role' => 'teacher']);
    $visitor = User::factory()->create();
    $group = SchoolGroup::create([
        'owner_id' => $owner->id,
        'name' => 'Science Club',
        'type' => 'club',
        'is_private' => false,
    ]);
    Post::create([
        'user_id' => $owner->id,
        'group_id' => $group->id,
        'body' => 'Public group post',
        'visibility' => 'public',
    ]);
    Post::create([
        'user_id' => $owner->id,
        'group_id' => $group->id,
        'body' => 'Members-only post',
        'visibility' => 'group',
    ]);

    $this->actingAs($visitor)
        ->get(route('groups.show', $group))
        ->assertOk()
        ->assertSee('Public group post')
        ->assertDontSee('Members-only post');
});

test('approved student members can post to the group with visible like counts', function () {
    $owner = User::factory()->create(['role' => 'teacher']);
    $student = User::factory()->create();
    $group = SchoolGroup::create([
        'owner_id' => $owner->id,
        'name' => 'Science Club',
        'type' => 'club',
        'is_private' => false,
    ]);
    GroupMember::create([
        'group_id' => $group->id,
        'user_id' => $student->id,
        'role' => 'member',
        'status' => 'approved',
    ]);
    $existingPost = Post::create([
        'user_id' => $owner->id,
        'group_id' => $group->id,
        'body' => 'Popular group post',
        'visibility' => 'group',
    ]);
    Like::create([
        'user_id' => $student->id,
        'likeable_id' => $existingPost->id,
        'likeable_type' => Post::class,
    ]);

    $this->actingAs($student)
        ->get(route('groups.show', $group))
        ->assertOk()
        ->assertSee('Popular group post')
        ->assertSee('data-like-count class="empty:hidden">1</span>', false)
        ->assertSee('Post to group');

    $this->post(route('posts.store'), [
        'body' => 'Student group update',
        'visibility' => 'group',
        'group_id' => $group->id,
    ])
        ->assertRedirect(route('groups.show', $group));

    $this->assertDatabaseHas('posts', [
        'user_id' => $student->id,
        'group_id' => $group->id,
        'body' => 'Student group update',
        'visibility' => 'group',
    ]);
});
