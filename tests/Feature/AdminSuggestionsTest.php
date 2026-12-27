<?php

use App\Models\ActivityLog;
use App\Models\Suggestion;
use App\Models\User;
use App\Notifications\SuggestionRespondedNotification;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'approved', 'name' => 'Ada Admin']);
    $this->student = User::factory()->create(['status' => 'approved', 'name' => 'Sam Student', 'grade' => 'Grade 9', 'section' => '9-A']);
});

function suggest(User $user, string $body, array $extra = []): Suggestion
{
    return Suggestion::create(['user_id' => $user->id, 'body' => $body] + $extra);
}

test('suggestions sent by students reach the admin page with who sent them', function () {
    $this->actingAs($this->student)
        ->post(route('suggestions.store'), ['body' => 'Please add more benches in the courtyard.'])
        ->assertSessionHas('status', 'Thanks! Your suggestion was sent to the school.');

    $this->actingAs($this->admin)->get(route('admin.suggestions'))
        ->assertOk()
        ->assertSee('Please add more benches in the courtyard.')
        ->assertSee('Sam Student')
        ->assertSee('Grade 9 · 9-A');
});

test('only administrators can open or change the suggestion box', function () {
    $suggestion = suggest($this->student, 'A suggestion for the school.');
    $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'approved']);

    foreach ([$this->student, $teacher] as $user) {
        $this->actingAs($user)->get(route('admin.suggestions'))->assertForbidden();
        $this->actingAs($user)->patch(route('admin.suggestions.update', $suggestion), ['status' => 'reviewed'])->assertForbidden();
    }
});

test('the New tab shows waiting suggestions oldest first, with counts on each tab', function () {
    suggest($this->student, 'Newer idea here')->forceFill(['created_at' => now()->subDay()])->save();
    suggest($this->student, 'Older idea here')->forceFill(['created_at' => now()->subDays(3)])->save();
    suggest($this->student, 'Already handled idea', ['status' => 'reviewed']);

    $this->actingAs($this->admin)->get(route('admin.suggestions'))
        ->assertSeeInOrder(['New', '2', 'Reviewed', '1', 'Replied', '0', 'All', '3'])
        ->assertSeeInOrder(['Older idea here', 'Newer idea here'])
        ->assertDontSee('Already handled idea');

    $this->actingAs($this->admin)->get(route('admin.suggestions', ['status' => 'reviewed']))
        ->assertSee('Already handled idea')
        ->assertDontSee('Older idea here');
});

test('an unknown tab falls back to New and an empty tab explains itself', function () {
    $this->actingAs($this->admin)->get(route('admin.suggestions', ['status' => 'bogus']))
        ->assertOk()
        ->assertSee('Nothing new in the suggestion box');
});

test('marking a suggestion reviewed and moving it back is logged', function () {
    $suggestion = suggest($this->student, 'Longer lunch breaks please.');

    $this->actingAs($this->admin)->patch(route('admin.suggestions.update', $suggestion), ['status' => 'reviewed'])
        ->assertRedirect()
        ->assertSessionHas('status', 'Marked as reviewed.');
    expect($suggestion->fresh()->status)->toBe('reviewed');

    $this->actingAs($this->admin)->patch(route('admin.suggestions.update', $suggestion), ['status' => 'new']);
    expect($suggestion->fresh()->status)->toBe('new')
        ->and(ActivityLog::where('subject_type', Suggestion::class)->pluck('action')->all())
        ->toBe(['suggestion_reviewed', 'suggestion_new']);
});

test('replying records who replied, marks it replied and notifies the student once per change', function () {
    $suggestion = suggest($this->student, 'Start a coding club.');

    $this->actingAs($this->admin)
        ->patch(route('admin.suggestions.update', $suggestion), ['response' => '  Great idea, we will ask the IT teacher.  '])
        ->assertSessionHas('status', 'Reply sent to the student.');

    $suggestion->refresh();
    expect($suggestion->status)->toBe('responded')
        ->and($suggestion->response)->toBe('Great idea, we will ask the IT teacher.')
        ->and($suggestion->responded_by)->toBe($this->admin->id)
        ->and($suggestion->responded_at)->not->toBeNull();

    $notifications = $this->student->notifications()->where('type', SuggestionRespondedNotification::class);
    expect($notifications->count())->toBe(1)
        ->and($notifications->first()->data['message'])->toContain('Great idea, we will ask the IT teacher.');

    // Saving the same reply again sends nothing; editing it sends a new notification.
    $this->actingAs($this->admin)->patch(route('admin.suggestions.update', $suggestion), ['response' => 'Great idea, we will ask the IT teacher.']);
    expect($this->student->notifications()->count())->toBe(1);
    $this->actingAs($this->admin)->patch(route('admin.suggestions.update', $suggestion), ['response' => 'Update: the club starts in March.']);
    expect($this->student->notifications()->count())->toBe(2);
});

test('a replied suggestion keeps its status', function () {
    $suggestion = suggest($this->student, 'Water fountains on every floor.', ['status' => 'responded', 'response' => 'Done!', 'responded_by' => $this->admin->id, 'responded_at' => now()]);

    $this->actingAs($this->admin)->patch(route('admin.suggestions.update', $suggestion), ['status' => 'new'])->assertStatus(422);
    expect($suggestion->fresh()->status)->toBe('responded');
});

test('a reply or status is required, and replies have a length limit', function () {
    $suggestion = suggest($this->student, 'Some idea for the school.');

    $this->actingAs($this->admin)->patch(route('admin.suggestions.update', $suggestion), [])->assertSessionHasErrors(['response', 'status']);
    $this->actingAs($this->admin)->patch(route('admin.suggestions.update', $suggestion), ['response' => str_repeat('a', 2001)])->assertSessionHasErrors('response');
    $this->actingAs($this->admin)->patch(route('admin.suggestions.update', $suggestion), ['status' => 'responded'])->assertSessionHasErrors('status');
});

test('the student sees their own suggestions, their status and the reply', function () {
    suggest($this->student, 'Mine, still waiting.');
    suggest($this->student, 'Mine, with a reply.', ['status' => 'responded', 'response' => 'Thanks, we will look into it.', 'responded_by' => $this->admin->id, 'responded_at' => now()]);
    suggest(User::factory()->create(), 'Someone else entirely.');

    $this->actingAs($this->student)->get(route('suggestions.index'))
        ->assertSee('Your suggestions')
        ->assertSee('Mine, still waiting.')
        ->assertSee('Waiting to be read')
        ->assertSee('Thanks, we will look into it.')
        ->assertSee('Reply from Ada Admin')
        ->assertDontSee('Someone else entirely.');
});

test('suggestions from removed accounts stay readable but cannot be replied to', function () {
    $leaver = User::factory()->create(['status' => 'approved', 'name' => 'Lee Leaver']);
    $suggestion = suggest($leaver, 'Kept after I leave.');
    $leaver->delete();

    $this->actingAs($this->admin)->get(route('admin.suggestions'))
        ->assertSee('Kept after I leave.')
        ->assertSee('Deleted user')
        ->assertDontSee('id="reply-'.$suggestion->id.'"', false);
});

test('admins see the number of new suggestions in the menu and on the dashboard', function () {
    suggest($this->student, 'First new idea.');
    suggest($this->student, 'Second new idea.');

    $this->actingAs($this->admin)->get(route('admin.dashboard'))
        ->assertSee('Read new suggestions (2)')
        ->assertSee(route('admin.suggestions'));
});

test('the delete-account warning says what is actually removed', function () {
    $this->actingAs($this->student)->get(route('profile.edit'))
        ->assertSee('Groups you own are kept for their members')
        ->assertDontSee('Groups you own are deleted')
        ->assertDontSee('credited to "Deleted user"', false);
});
