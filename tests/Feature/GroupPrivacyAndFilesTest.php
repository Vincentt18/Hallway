<?php

use App\Models\ActivityLog;
use App\Models\GroupFile;
use App\Models\GroupMember;
use App\Models\SchoolGroup;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->owner = User::factory()->create(['role' => 'teacher', 'name' => 'Owner Olive']);
    $this->member = User::factory()->create(['name' => 'Member Max']);
    $this->other = User::factory()->create(['name' => 'Other Oscar']);
    $this->group = SchoolGroup::create(['owner_id' => $this->owner->id, 'name' => 'Drama', 'type' => 'club', 'is_private' => true]);
    gpfJoin($this->group, $this->owner, 'owner');
    gpfJoin($this->group, $this->member);
    gpfJoin($this->group, $this->other);
});

function gpfJoin(SchoolGroup $group, User $user, string $role = 'member', string $status = 'approved'): void
{
    GroupMember::create(['group_id' => $group->id, 'user_id' => $user->id, 'role' => $role, 'status' => $status]);
}

function gpfFile(SchoolGroup $group, User $uploader, string $name = 'notes.pdf'): GroupFile
{
    Storage::disk('local')->put('group-files/'.$name, '%PDF-1.4');

    return GroupFile::create([
        'group_id' => $group->id, 'uploaded_by' => $uploader->id, 'name' => $name,
        'path' => 'group-files/'.$name, 'mime_type' => 'application/pdf', 'size' => 8,
    ]);
}

function gpfStatus(SchoolGroup $group, User $user): ?string
{
    return GroupMember::where('group_id', $group->id)->where('user_id', $user->id)->value('status');
}

test('making a private group public lets in everyone waiting to join', function () {
    $waiting = User::factory()->count(2)->create();
    $waiting->each(fn ($user) => gpfJoin($this->group, $user, status: 'pending'));

    $this->actingAs($this->owner)->get(route('groups.edit', $this->group))->assertOk()
        ->assertSee('2 people are waiting to join. Making the group public lets them in.');

    $this->actingAs($this->owner)
        ->patch(route('groups.update', $this->group), ['name' => 'Drama', 'type' => 'club'])
        ->assertRedirect(route('groups.show', $this->group))
        ->assertSessionHas('status', 'Group updated. It is public now, so the 2 people waiting to join were let in.');

    $waiting->each(fn ($user) => expect(gpfStatus($this->group, $user))->toBe('approved'));
});

test('other group edits leave join requests alone', function () {
    $waiting = User::factory()->create();
    gpfJoin($this->group, $waiting, status: 'pending');

    $this->actingAs($this->owner)
        ->patch(route('groups.update', $this->group), ['name' => 'Drama Club', 'type' => 'club', 'is_private' => '1'])
        ->assertSessionHas('status', 'Group updated.');

    expect(gpfStatus($this->group, $waiting))->toBe('pending');
});

test('the uploader can delete their own file, which removes it from the disk', function () {
    $file = gpfFile($this->group, $this->member);

    $this->actingAs($this->member)->get(route('groups.show', $this->group))
        ->assertSee('Delete notes.pdf', false)->assertSee('Member Max');

    $this->actingAs($this->member)->from(route('groups.show', $this->group))
        ->delete(route('groups.files.destroy', $file))
        ->assertRedirect(route('groups.show', $this->group))
        ->assertSessionHas('status', 'Deleted "notes.pdf".');

    expect(GroupFile::find($file->id))->toBeNull();
    Storage::disk('local')->assertMissing('group-files/notes.pdf');
    expect(ActivityLog::where('action', 'deleted_group_file')->first()->metadata['file'])->toBe('notes.pdf');
});

test('the owner, moderators and administrators can delete anyone\'s file', function () {
    $moderator = User::factory()->create();
    gpfJoin($this->group, $moderator, 'moderator');
    $admin = User::factory()->create(['role' => 'admin']);

    foreach ([$this->owner, $moderator, $admin] as $i => $user) {
        $file = gpfFile($this->group, $this->member, "file{$i}.pdf");
        $this->actingAs($user)->delete(route('groups.files.destroy', $file))->assertRedirect();
        expect(GroupFile::find($file->id))->toBeNull();
    }
});

test('other members cannot delete someone else\'s file, and see no delete button', function () {
    $file = gpfFile($this->group, $this->member);

    $this->actingAs($this->other)->get(route('groups.show', $this->group))
        ->assertSee('notes.pdf')->assertDontSee('Delete notes.pdf', false);
    $this->actingAs($this->other)->delete(route('groups.files.destroy', $file))->assertForbidden();

    expect(GroupFile::find($file->id))->not->toBeNull();
    Storage::disk('local')->assertExists('group-files/notes.pdf');
});

test('visitors to a public group see the file list but not the upload form or download links', function () {
    $this->group->update(['is_private' => false]);
    $file = gpfFile($this->group, $this->member);
    $visitor = User::factory()->create();

    $this->actingAs($visitor)->get(route('groups.show', $this->group))->assertOk()
        ->assertSee('notes.pdf')
        ->assertSee('Join the group to download its files.')
        ->assertDontSee(route('groups.files.download', $file))
        ->assertDontSee(route('groups.files.store', $this->group));
});

test('a group with no files says so', function () {
    $this->actingAs($this->member)->get(route('groups.show', $this->group))->assertSee('No files shared yet.');
});
