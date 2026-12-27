<?php

use App\Models\ActivityLog;
use App\Models\Event;
use App\Models\EventRsvp;
use App\Models\GroupMember;
use App\Models\Poll;
use App\Models\PollVote;
use App\Models\Post;
use App\Models\SchoolGroup;
use App\Models\User;
use App\Notifications\EventChangedNotification;
use App\Notifications\GroupDeletedNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

function makeEvent(User $creator, array $attributes = []): Event
{
    return Event::create([
        'creator_id' => $creator->id,
        'title' => 'Science fair',
        'location' => 'Gym',
        'starts_at' => now()->addWeek()->setTime(9, 0),
        'ends_at' => now()->addWeek()->setTime(12, 0),
        ...$attributes,
    ]);
}

function eventForm(Event $event, array $changes = []): array
{
    return [
        'title' => $event->title,
        'description' => $event->description,
        'location' => $event->location,
        'starts_at' => $event->starts_at->format('Y-m-d\TH:i'),
        'ends_at' => $event->ends_at?->format('Y-m-d\TH:i'),
        ...$changes,
    ];
}

function rsvp(Event $event, User $user, string $status): void
{
    EventRsvp::create(['event_id' => $event->id, 'user_id' => $user->id, 'status' => $status]);
}

function makeGroup(User $owner, string $name = 'Robotics Club'): SchoolGroup
{
    $group = SchoolGroup::create(['owner_id' => $owner->id, 'name' => $name, 'type' => 'club']);
    GroupMember::create(['group_id' => $group->id, 'user_id' => $owner->id, 'role' => 'owner', 'status' => 'approved']);

    return $group;
}

function joinGroup(SchoolGroup $group, User $user, string $status = 'approved'): void
{
    GroupMember::create(['group_id' => $group->id, 'user_id' => $user->id, 'role' => 'member', 'status' => $status]);
}

function makePoll(User $creator, array $options = ['Pizza', 'Pasta']): Poll
{
    $poll = Poll::create(['created_by' => $creator->id, 'question' => 'Lunch?']);
    $poll->options()->createMany(collect($options)->map(fn ($label) => ['label' => $label])->all());

    return $poll;
}

// ---------- Events ----------

test('only the organiser or an admin can edit and delete an event', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $other = User::factory()->create(['role' => 'teacher']);
    $admin = User::factory()->create(['role' => 'admin']);
    $event = makeEvent($teacher);

    $this->actingAs($other)->get(route('events.edit', $event))->assertForbidden();
    $this->actingAs($other)->patch(route('events.update', $event), eventForm($event, ['title' => 'Hacked']))->assertForbidden();
    $this->actingAs($other)->delete(route('events.destroy', $event))->assertForbidden();
    expect($event->fresh()->title)->toBe('Science fair');

    $this->actingAs($teacher)->get(route('events.edit', $event))->assertOk()->assertSee('Cancel event');
    $this->actingAs($admin)->get(route('events.edit', $event))->assertOk();
    $this->actingAs($admin)->patch(route('events.update', $event), eventForm($event, ['title' => 'Science fair 2027']))
        ->assertRedirect(route('events.show', $event));
    expect($event->fresh()->title)->toBe('Science fair 2027');
});

test('the event page shows the edit link only to people who can manage it', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $student = User::factory()->create();
    $event = makeEvent($teacher);

    $this->actingAs($teacher)->get(route('events.show', $event))->assertSee(route('events.edit', $event));
    $this->actingAs($student)->get(route('events.show', $event))->assertDontSee(route('events.edit', $event));
});

test('moving an event tells the people who planned to come, but not the ones who said no', function () {
    Notification::fake();
    $teacher = User::factory()->create(['role' => 'teacher']);
    [$going, $interested, $notGoing] = User::factory()->count(3)->create();
    $event = makeEvent($teacher);
    rsvp($event, $going, 'going');
    rsvp($event, $interested, 'interested');
    rsvp($event, $notGoing, 'not_going');
    rsvp($event, $teacher, 'going');

    $this->actingAs($teacher)
        ->patch(route('events.update', $event), eventForm($event, ['location' => 'Library']))
        ->assertSessionHas('status', 'Event updated. 2 people who planned to come were told about the change.');

    Notification::assertSentTo([$going, $interested], EventChangedNotification::class,
        fn ($notification, $channels, $user) => str_contains($notification->toArray($user)['message'], 'at Library'));
    Notification::assertNotSentTo([$notGoing, $teacher], EventChangedNotification::class);
    expect(ActivityLog::where('action', 'updated_event')->where('subject_id', $event->id)->exists())->toBeTrue();
});

test('fixing only the title or description does not notify anyone', function () {
    Notification::fake();
    $teacher = User::factory()->create(['role' => 'teacher']);
    $going = User::factory()->create();
    $event = makeEvent($teacher);
    rsvp($event, $going, 'going');

    $this->actingAs($teacher)
        ->patch(route('events.update', $event), eventForm($event, ['title' => 'Science Fair', 'description' => 'Bring a project']))
        ->assertSessionHas('status', 'Event updated.');

    Notification::assertNothingSent();
});

test('an event must still end after it starts when edited', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $event = makeEvent($teacher);

    $this->actingAs($teacher)
        ->patch(route('events.update', $event), eventForm($event, ['ends_at' => $event->starts_at->copy()->subDay()->format('Y-m-d\TH:i')]))
        ->assertSessionHasErrors('ends_at');
});

test('the cover image can be removed when editing', function () {
    Storage::fake('public');
    Storage::disk('public')->put('events/old.jpg', 'image');
    $teacher = User::factory()->create(['role' => 'teacher']);
    $event = makeEvent($teacher, ['cover' => 'events/old.jpg']);

    $this->actingAs($teacher)->get(route('events.edit', $event))->assertSee('Remove the current cover image');
    $this->actingAs($teacher)->patch(route('events.update', $event), eventForm($event, ['remove_cover' => '1']));

    expect($event->fresh()->cover)->toBeNull();
    Storage::disk('public')->assertMissing('events/old.jpg');
});

test('cancelling an upcoming event notifies the people coming and hides it', function () {
    Notification::fake();
    $teacher = User::factory()->create(['role' => 'teacher']);
    $going = User::factory()->create();
    $event = makeEvent($teacher);
    rsvp($event, $going, 'going');

    $this->actingAs($teacher)->delete(route('events.destroy', $event))
        ->assertRedirect(route('events.index'))
        ->assertSessionHas('status', 'Event cancelled. 1 person who planned to come was notified.');

    Notification::assertSentTo($going, EventChangedNotification::class,
        fn ($notification, $channels, $user) => $notification->toArray($user)['title'] === 'Event cancelled');
    expect(Event::find($event->id))->toBeNull()
        ->and(Event::withTrashed()->find($event->id))->not->toBeNull();
    $this->actingAs($going)->get(route('events.show', $event))->assertNotFound();
    $this->actingAs($going)->get(route('events.index'))->assertDontSee('Science fair');
});

test('deleting an event that has already ended sends no cancellation', function () {
    Notification::fake();
    $teacher = User::factory()->create(['role' => 'teacher']);
    $went = User::factory()->create();
    $event = makeEvent($teacher, ['starts_at' => now()->subWeek(), 'ends_at' => now()->subWeek()->addHour()]);
    rsvp($event, $went, 'going');

    $this->actingAs($teacher)->get(route('events.edit', $event))->assertSee('Delete event')->assertDontSee('Cancel event');
    $this->actingAs($teacher)->delete(route('events.destroy', $event))->assertSessionHas('status', 'Event deleted.');

    Notification::assertNothingSent();
});

test('nobody can respond to an event that has ended', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $student = User::factory()->create();
    $event = makeEvent($teacher, ['starts_at' => now()->subDay(), 'ends_at' => now()->subDay()->addHour()]);

    $this->actingAs($student)->postJson(route('events.rsvp', $event), ['status' => 'going'])->assertStatus(422);
    $this->actingAs($student)->get(route('events.show', $event))->assertSee('This event has ended.')->assertDontSee('data-event-rsvp=', false);
    expect(EventRsvp::count())->toBe(0);

    $upcoming = makeEvent($teacher);
    $this->actingAs($student)->get(route('events.show', $upcoming))->assertSee('data-event-rsvp=', false);
    $this->actingAs($student)->postJson(route('events.rsvp', $upcoming), ['status' => 'going'])->assertOk();
});

// ---------- Groups ----------

test('only the owner or an admin can edit and delete a group', function () {
    $owner = User::factory()->create(['role' => 'teacher']);
    $member = User::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);
    $group = makeGroup($owner);
    joinGroup($group, $member);
    $form = ['name' => 'Robotics', 'description' => 'Build robots', 'type' => 'club', 'is_private' => '1'];

    $this->actingAs($member)->get(route('groups.edit', $group))->assertForbidden();
    $this->actingAs($member)->patch(route('groups.update', $group), $form)->assertForbidden();
    $this->actingAs($member)->delete(route('groups.destroy', $group), ['confirm_name' => 'Robotics Club'])->assertForbidden();
    $this->actingAs($member)->get(route('groups.show', $group))->assertDontSee(route('groups.edit', $group));

    $this->actingAs($owner)->get(route('groups.show', $group))->assertSee(route('groups.edit', $group));
    $this->actingAs($owner)->get(route('groups.edit', $group))->assertOk()->assertSee('Delete group');
    $this->actingAs($admin)->patch(route('groups.update', $group), $form)->assertRedirect();

    $group->refresh();
    expect($group->name)->toBe('Robotics')->and($group->is_private)->toBeTrue();

    // Unticking the box makes it public again.
    unset($form['is_private']);
    $this->actingAs($owner)->patch(route('groups.update', $group), $form)->assertSessionHasNoErrors();
    expect($group->fresh()->is_private)->toBeFalse();
});

test('deleting a group needs its exact name typed', function () {
    $owner = User::factory()->create(['role' => 'teacher']);
    $group = makeGroup($owner);

    $this->actingAs($owner)->delete(route('groups.destroy', $group), ['confirm_name' => 'Robotics'])
        ->assertSessionHasErrors('confirm_name');
    $this->actingAs($owner)->delete(route('groups.destroy', $group))->assertSessionHasErrors('confirm_name');
    expect(SchoolGroup::find($group->id))->not->toBeNull();

    // Capitals and stray spaces don't matter.
    $this->actingAs($owner)->delete(route('groups.destroy', $group), ['confirm_name' => '  robotics club '])
        ->assertRedirect(route('groups.index'))
        ->assertSessionHas('status', '"Robotics Club" was deleted.');
    expect(SchoolGroup::find($group->id))->toBeNull();
});

test('deleting a group tells its members and takes its posts out of every feed', function () {
    Notification::fake();
    $owner = User::factory()->create(['role' => 'teacher']);
    $member = User::factory()->create();
    $pending = User::factory()->create();
    $group = makeGroup($owner);
    joinGroup($group, $member);
    joinGroup($group, $pending, 'pending');
    $post = Post::create(['user_id' => $member->id, 'group_id' => $group->id, 'body' => 'Club meeting at 3', 'visibility' => 'group']);
    $outside = Post::create(['user_id' => $member->id, 'body' => 'Hello school', 'visibility' => 'public']);

    expect(Post::visibleTo($member)->whereKey($post->id)->exists())->toBeTrue();

    $this->actingAs($owner)->delete(route('groups.destroy', $group), ['confirm_name' => 'Robotics Club']);

    Notification::assertSentTo($member, GroupDeletedNotification::class);
    Notification::assertNotSentTo([$owner, $pending], GroupDeletedNotification::class);
    foreach ([$member, $owner] as $viewer) {
        expect(Post::visibleTo($viewer)->whereKey($post->id)->exists())->toBeFalse()
            ->and(Post::visibleTo($viewer)->whereKey($outside->id)->exists())->toBeTrue();
    }
    $this->actingAs($member)->get(route('dashboard'))->assertDontSee('Club meeting at 3')->assertSee('Hello school');
    $this->actingAs($member)->get(route('groups.show', $group))->assertNotFound();
    expect(ActivityLog::where('action', 'deleted_group')->exists())->toBeTrue();
});

test('the admin groups and events pages link to the edit pages', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $owner = User::factory()->create(['role' => 'teacher', 'name' => 'Ms Reyes']);
    $group = makeGroup($owner);
    $event = makeEvent($owner);

    $this->actingAs($admin)->get(route('admin.groups'))->assertOk()
        ->assertSee(route('groups.edit', $group))->assertSee('Owned by Ms Reyes');
    $this->actingAs($admin)->get(route('admin.events'))->assertOk()
        ->assertSee(route('events.edit', $event))->assertSee('By Ms Reyes');
});

// ---------- Polls ----------

test('only the poll author or an admin can change, close or delete a poll', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $otherTeacher = User::factory()->create(['role' => 'teacher']);
    $admin = User::factory()->create(['role' => 'admin']);
    $poll = makePoll($teacher);

    $this->actingAs($otherTeacher)->patch(route('polls.update', $poll), ['question' => 'Hacked?'])->assertForbidden();
    $this->actingAs($otherTeacher)->post(route('polls.close', $poll))->assertForbidden();
    $this->actingAs($otherTeacher)->delete(route('polls.destroy', $poll))->assertForbidden();
    $this->actingAs($otherTeacher)->get(route('polls.index'))->assertDontSee(route('polls.destroy', $poll));

    $this->actingAs($teacher)->get(route('polls.index'))->assertSee(route('polls.destroy', $poll))->assertSee('Edit poll');
    $this->actingAs($admin)->patch(route('polls.update', $poll), ['question' => 'Lunch on Friday?'])
        ->assertRedirect(route('polls.index'));
    expect($poll->fresh()->question)->toBe('Lunch on Friday?');
});

test('poll options can change until someone votes', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $student = User::factory()->create();
    $poll = makePoll($teacher);

    $this->actingAs($teacher)->patch(route('polls.update', $poll), ['question' => 'Lunch?', 'options' => "Pizza\nTacos\nSalad"]);
    expect($poll->options()->pluck('label')->all())->toBe(['Pizza', 'Tacos', 'Salad']);

    $this->actingAs($teacher)->patch(route('polls.update', $poll), ['question' => 'Lunch?', 'options' => 'Only one'])
        ->assertSessionHasErrors('options');

    PollVote::create(['poll_id' => $poll->id, 'poll_option_id' => $poll->options()->first()->id, 'user_id' => $student->id]);

    $this->actingAs($teacher)->get(route('polls.index'))->assertSee('The options can\'t change now that people have voted.', false);
    $this->actingAs($teacher)->patch(route('polls.update', $poll), ['question' => 'Lunch?', 'options' => "A\nB"])->assertStatus(422);
    $this->actingAs($teacher)->patch(route('polls.update', $poll), ['question' => 'Lunch today?'])->assertRedirect();

    expect($poll->fresh()->question)->toBe('Lunch today?')
        ->and($poll->options()->pluck('label')->all())->toBe(['Pizza', 'Tacos', 'Salad'])
        ->and(PollVote::count())->toBe(1);
});

test('closing a poll stops voting but keeps the results', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $student = User::factory()->create();
    $poll = makePoll($teacher);

    $this->actingAs($teacher)->post(route('polls.close', $poll))
        ->assertSessionHas('status', 'Poll closed. The results stay visible.');

    expect($poll->fresh()->isClosed())->toBeTrue();
    $this->actingAs($student)->postJson(route('polls.vote', $poll), ['option_id' => $poll->options()->first()->id])->assertStatus(422);
    $this->actingAs($student)->get(route('polls.index'))->assertSee('Closed')->assertSee('Pizza');
    $this->actingAs($teacher)->get(route('polls.index'))->assertDontSee('Close now');
});

test('deleting a poll removes it from the list', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $student = User::factory()->create();
    $poll = makePoll($teacher);

    $this->actingAs($teacher)->delete(route('polls.destroy', $poll))->assertSessionHas('status', 'Poll deleted.');

    expect(Poll::find($poll->id))->toBeNull();
    $this->actingAs($student)->get(route('polls.index'))->assertDontSee('Lunch?')->assertSee('No polls yet');
    $this->actingAs($student)->postJson(route('polls.vote', $poll), ['option_id' => 1])->assertNotFound();
});
