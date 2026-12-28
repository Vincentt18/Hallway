<?php

use App\Models\ActivityLog;
use App\Models\Conversation;
use App\Models\GroupMember;
use App\Models\Message;
use App\Models\Post;
use App\Models\Report;
use App\Models\SchoolGroup;
use App\Models\User;
use App\Notifications\GroupDeletedNotification;
use App\Notifications\GroupOwnershipNotification;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->student = User::factory()->create();
    $this->teacher = User::factory()->create(['role' => 'teacher', 'name' => 'Teacher Tess']);
    $this->colleague = User::factory()->create(['role' => 'teacher', 'name' => 'Colleague Cole']);
    $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Ada']);
});

function ownedGroup(User $owner, array $members = [], string $name = 'Robotics'): SchoolGroup
{
    $group = SchoolGroup::create(['owner_id' => $owner->id, 'name' => $name, 'type' => 'club']);
    GroupMember::create(['group_id' => $group->id, 'user_id' => $owner->id, 'role' => 'owner', 'status' => 'approved']);
    foreach ($members as $member) {
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => 'member', 'status' => 'approved']);
    }

    return $group;
}

function roleIn(SchoolGroup $group, User $user): ?string
{
    return GroupMember::where('group_id', $group->id)->where('user_id', $user->id)->value('role');
}

/*
 * Live badges
 */

test('the badges endpoint returns the current counts and is never cached', function () {
    $friend = User::factory()->create();
    $conversation = Conversation::create(['type' => 'direct']);
    $conversation->users()->attach([$this->student->id, $friend->id]);
    Message::create(['conversation_id' => $conversation->id, 'sender_id' => $friend->id, 'body' => 'hi']);
    $this->student->notify(new GroupDeletedNotification('Chess Club'));

    $this->actingAs($this->student)->getJson(route('badges'))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertExactJson([
            'messages' => 1, 'notifications' => 1,
            'admin-users' => 0, 'admin-reports' => 0, 'admin-flags' => 0, 'admin-suggestions' => 0, 'admin-total' => 0, 'questions' => 0,
        ]);

    // Admin counts are only worked out for administrators.
    User::factory()->create(['status' => 'pending']);
    Report::create(['reporter_id' => $this->student->id, 'reportable_type' => Post::class, 'reportable_id' => 1, 'reason' => 'spam', 'status' => 'open']);
    $this->actingAs($this->student)->getJson(route('badges'))->assertJson(['admin-users' => 0, 'admin-reports' => 0]);
    $this->actingAs($this->admin)->getJson(route('badges'))->assertJson(['admin-users' => 1, 'admin-reports' => 1, 'admin-total' => 2]);
});

test('signed-out visitors get no counts', function () {
    $this->getJson(route('badges'))->assertUnauthorized();
});

test('every badge is in the page even at zero, so it can appear without a reload', function () {
    $html = $this->actingAs($this->student)->get(route('dashboard'))->getContent();

    expect($html)->toContain('<meta name="badge-counts" content="')
        ->and($html)->toMatch('/data-badge="messages" data-badge-max="99" class="[^"]*\bhidden\b/')
        ->and($html)->toMatch('/data-badge="messages" data-badge-max="9" class="[^"]*\bhidden\b/')
        ->and($html)->toMatch('/data-badge="notifications" class="[^"]*\bhidden\b/')
        // Students have no admin badges at all.
        ->and($html)->not->toContain('data-badge="admin-');

    $this->student->notify(new GroupDeletedNotification('Chess Club'));
    $html = $this->actingAs($this->student)->get(route('dashboard'))->getContent();
    expect($html)->toMatch('/data-badge="notifications" class="(?![^"]*\bhidden\b)[^"]*"/')
        ->and($html)->toContain('&quot;notifications&quot;:1');

    $this->actingAs($this->admin)->get(route('dashboard'))->assertSee('data-badge="admin-total"', false);
});

/*
 * Handing a group over
 */

test('an owner can hand the group to another teacher in it and stays as a member', function () {
    Notification::fake();
    $group = ownedGroup($this->teacher, [$this->colleague, $this->student]);

    $this->actingAs($this->teacher)->post(route('groups.transfer', $group), ['new_owner_id' => $this->colleague->id])
        ->assertRedirect(route('groups.show', $group))
        ->assertSessionHas('status', 'Colleague Cole now owns this group.');

    expect($group->fresh()->owner_id)->toBe($this->colleague->id)
        ->and(roleIn($group, $this->colleague))->toBe('owner')
        ->and(roleIn($group, $this->teacher))->toBe('member')
        ->and(ActivityLog::where('action', 'transferred_group')->where('subject_id', $group->id)->exists())->toBeTrue();
    Notification::assertSentTo($this->colleague, GroupOwnershipNotification::class,
        fn ($notification, $channels, $user) => $notification->toArray($user)['message'] === 'Teacher Tess made you the owner of "Robotics".');

    // The new owner manages it now; the old one doesn't.
    $this->actingAs($this->colleague)->get(route('groups.edit', $group))->assertOk();
    $this->actingAs($this->teacher)->get(route('groups.edit', $group))->assertForbidden();
});

test('a group can only go to a teacher or administrator who is a member', function () {
    $group = ownedGroup($this->teacher, [$this->student]);
    $outsider = User::factory()->create(['role' => 'teacher']);

    foreach ([$this->student, $outsider] as $wrong) {
        $this->actingAs($this->teacher)->post(route('groups.transfer', $group), ['new_owner_id' => $wrong->id])
            ->assertSessionHasErrors('new_owner_id');
    }
    expect($group->fresh()->owner_id)->toBe($this->teacher->id);

    // Nobody but the owner or an administrator may hand it over.
    $this->actingAs($this->student)->post(route('groups.transfer', $group), ['new_owner_id' => $this->student->id])->assertForbidden();
});

test('an administrator can hand any group over', function () {
    $group = ownedGroup($this->teacher, [$this->colleague]);

    $this->actingAs($this->admin)->post(route('groups.transfer', $group), ['new_owner_id' => $this->colleague->id])->assertRedirect();

    expect($group->fresh()->owner_id)->toBe($this->colleague->id);
});

test('the edit page offers only teachers and administrators in the group', function () {
    $group = ownedGroup($this->teacher, [$this->student]);
    $this->actingAs($this->teacher)->get(route('groups.edit', $group))
        ->assertSee('Transfer ownership')
        ->assertSee("There's nobody to hand it to yet.", false)
        ->assertDontSee('name="new_owner_id"', false);

    GroupMember::create(['group_id' => $group->id, 'user_id' => $this->colleague->id, 'role' => 'member', 'status' => 'approved']);
    GroupMember::create(['group_id' => $group->id, 'user_id' => $this->admin->id, 'role' => 'member', 'status' => 'pending']);

    $page = $this->actingAs($this->teacher)->get(route('groups.edit', $group))->getContent();
    // Only the transfer list: the officers list further down offers every member.
    $html = str($page)->after('<select id="new_owner_id"')->before('</select>')->toString();
    expect($html)->toContain('<option value="'.$this->colleague->id.'"')
        ->and($html)->not->toContain('<option value="'.$this->student->id.'"')
        // Still waiting to be approved: not a member yet.
        ->and($html)->not->toContain('<option value="'.$this->admin->id.'"');
});

/*
 * Leaving
 */

test('members can leave from the group page, but the owner must hand it over first', function () {
    $group = ownedGroup($this->teacher, [$this->student]);

    $this->actingAs($this->student)->get(route('groups.show', $group))->assertSee('Leave group')->assertSee('Owner');
    $this->actingAs($this->student)->delete(route('groups.leave', $group))
        ->assertRedirect(route('groups.index'))
        ->assertSessionHas('status', 'You left "Robotics".');
    expect(roleIn($group, $this->student))->toBeNull();

    $this->actingAs($this->teacher)->get(route('groups.show', $group))
        ->assertDontSee('Leave group')->assertSee('You own this group.');
    $this->actingAs($this->teacher)->from(route('groups.show', $group))->delete(route('groups.leave', $group))
        ->assertRedirect(route('groups.show', $group))
        ->assertSessionHas('error');
    $this->actingAs($this->teacher)->deleteJson(route('groups.leave', $group))->assertStatus(422);
    expect(roleIn($group, $this->teacher))->toBe('owner');
});

/*
 * When the owner's account goes
 */

test('a teacher deleting their account hands their groups to another teacher in them', function () {
    $group = ownedGroup($this->teacher, [$this->student, $this->colleague]);
    $kept = Post::create(['user_id' => $this->student->id, 'group_id' => $group->id, 'body' => 'Student post', 'visibility' => 'group']);
    Post::create(['user_id' => $this->teacher->id, 'group_id' => $group->id, 'body' => 'Teacher post', 'visibility' => 'group']);

    $this->actingAs($this->teacher)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');

    $group = SchoolGroup::find($group->id);
    expect($group)->not->toBeNull()
        ->and($group->owner_id)->toBe($this->colleague->id)
        ->and(roleIn($group, $this->colleague))->toBe('owner')
        ->and(Post::find($kept->id))->not->toBeNull()
        ->and(Post::where('body', 'Teacher post')->exists())->toBeFalse();
    expect($this->colleague->notifications()->first()->data['message'])
        ->toBe('You\'re now the owner of "Robotics" because its previous owner\'s account was deleted.');
});

test('with no other teacher in the group, it goes to an administrator', function () {
    $group = ownedGroup($this->teacher, [$this->student]);

    $this->actingAs($this->teacher)->delete(route('profile.destroy'), ['password' => 'password']);

    expect(SchoolGroup::find($group->id)?->owner_id)->toBe($this->admin->id)
        ->and(roleIn($group, $this->admin))->toBe('owner');
});

test('an administrator deleting a teacher hands their groups over too', function () {
    $group = ownedGroup($this->teacher, [$this->colleague]);

    $this->actingAs($this->admin)->delete(route('admin.users.delete', $this->teacher))->assertRedirect();

    expect($group->fresh()->owner_id)->toBe($this->colleague->id);
    $log = ActivityLog::where('action', 'transferred_group')->first();
    expect($log->user_id)->toBe($this->admin->id)
        ->and($log->metadata['reason'])->toBe('owner_account_deleted');
});

test('the new-owner notification opens the group', function () {
    $group = ownedGroup($this->teacher, [$this->colleague]);
    $this->actingAs($this->teacher)->post(route('groups.transfer', $group), ['new_owner_id' => $this->colleague->id]);
    $item = $this->colleague->notifications()->first();

    $this->actingAs($this->colleague)->get(route('notifications.open', $item->id))->assertRedirect(route('groups.show', $group));
});

test('the group page names its owner, and the backfill makes missing owners members', function () {
    // A group made the way the old demo seeder did: owner set, but no membership row.
    $group = SchoolGroup::create(['owner_id' => $this->teacher->id, 'name' => 'Old Club', 'type' => 'club']);
    GroupMember::create(['group_id' => $group->id, 'user_id' => $this->student->id, 'role' => 'member', 'status' => 'approved']);
    // And one where the owner's row has the wrong role.
    $other = SchoolGroup::create(['owner_id' => $this->colleague->id, 'name' => 'Chess', 'type' => 'club']);
    GroupMember::create(['group_id' => $other->id, 'user_id' => $this->colleague->id, 'role' => 'member', 'status' => 'pending']);

    $this->actingAs($this->student)->get(route('groups.show', $group))->assertOk()->assertSee('Owned by Teacher Tess');

    $migration = require database_path('migrations/2026_12_29_000000_add_missing_group_owner_memberships.php');
    $migration->up();
    $migration->up(); // safe to run twice

    expect(roleIn($group, $this->teacher))->toBe('owner')
        ->and(GroupMember::where('group_id', $group->id)->where('user_id', $this->teacher->id)->count())->toBe(1)
        ->and(GroupMember::where('group_id', $other->id)->where('user_id', $this->colleague->id)->value('status'))->toBe('approved')
        ->and(roleIn($other, $this->colleague))->toBe('owner');
});

test('the demo seeder makes the group owner a member', function () {
    $this->seed();

    $group = SchoolGroup::where('name', 'Campus Science Club')->firstOrFail();
    expect(roleIn($group, $group->owner))->toBe('owner');
});
