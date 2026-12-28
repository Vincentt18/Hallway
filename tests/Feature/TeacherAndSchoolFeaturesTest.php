<?php

use App\Models\ActivityLog;
use App\Models\Comment;
use App\Models\GroupMember;
use App\Models\Like;
use App\Models\Poll;
use App\Models\PollVote;
use App\Models\Post;
use App\Models\Report;
use App\Models\SchoolDate;
use App\Models\SchoolGroup;
use App\Models\User;
use App\Notifications\ReportOutcomeNotification;
use App\Support\EmergencyAlert;
use App\Support\WrapUp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Ada Admin']);
    $this->teacher = User::factory()->create(['role' => 'teacher', 'name' => 'Tess Teacher']);
    $this->student = User::factory()->create(['name' => 'Sam Student', 'grade' => 'Grade 10', 'section' => 'B']);
    $this->classmate = User::factory()->create(['name' => 'Cleo Classmate', 'grade' => 'Grade 10', 'section' => 'B']);
    $this->other = User::factory()->create(['name' => 'Olive Other', 'grade' => 'Grade 8', 'section' => 'A']);
});

function tfaPost(User $author, array $attributes = []): Post
{
    return Post::create(['user_id' => $author->id, 'body' => 'Field trip on Friday!', 'visibility' => 'public', ...$attributes]);
}

function tfaAnnouncement(User $author, array $attributes = []): Post
{
    return tfaPost($author, ['body' => 'Bring your permission slips', 'is_announcement' => true, 'audience_grade' => 'Grade 10', 'audience_section' => 'B', ...$attributes]);
}

function tfaReport(User $reporter, Post $post): void
{
    test()->actingAs($reporter)->postJson(route('reports.store'), ['type' => 'post', 'id' => $post->id, 'reason' => 'Inappropriate'])->assertOk();
}

// ---- Quick quizzes -------------------------------------------------------------------

test('a star marks the right answer and makes the poll a quiz', function () {
    $this->actingAs($this->teacher)->post(route('polls.store'), ['question' => 'Capital of France?', 'options' => "Rome\n* Paris\nMadrid"])
        ->assertRedirect();

    $poll = Poll::sole();
    expect($poll->isQuiz())->toBeTrue()
        ->and($poll->options()->pluck('label')->all())->toBe(['Rome', 'Paris', 'Madrid'])
        ->and($poll->correct_option_id)->toBe($poll->options()->where('label', 'Paris')->value('id'));

    $this->actingAs($this->teacher)->get(route('polls.index'))->assertSee('Quiz')->assertSee('Right answer');
});

test('only one answer can be marked right, and the form keeps what was typed', function () {
    $this->actingAs($this->teacher)->from(route('polls.index'))
        ->post(route('polls.store'), ['question' => 'Pick', 'options' => "*A\n*B"])
        ->assertSessionHasErrors('options');
    expect(Poll::count())->toBe(0);

    // A failed list comes back as the text that was typed, not a broken page.
    $this->actingAs($this->teacher)->from(route('polls.index'))
        ->post(route('polls.store'), ['question' => 'Pick', 'options' => '*Only one'])
        ->assertSessionHasErrors('options');
    $this->actingAs($this->teacher)->get(route('polls.index'))->assertOk()->assertSee('*Only one', false);
});

test('students do not see quiz results until it closes, then see if they got it right', function () {
    $poll = Poll::create(['created_by' => $this->teacher->id, 'question' => '2 + 2?', 'closes_at' => now()->addDay()]);
    $options = $poll->options()->createMany([['label' => 'Three'], ['label' => 'Four']]);
    $poll->update(['correct_option_id' => $options[1]->id]);

    $this->actingAs($this->student)->postJson(route('polls.vote', $poll), ['option_id' => $options[1]->id])
        ->assertOk()->assertJson(['quiz' => true])->assertJsonMissingPath('results')->assertJsonMissingPath('correct_option_id');
    $this->actingAs($this->student)->get(route('polls.index'))->assertDontSee('You got it right!')->assertDontSee('Right answer');

    $this->travel(2)->days();
    $this->actingAs($this->student)->get(route('polls.index'))->assertSee('You got it right!');
});

test('teachers see quiz results by section', function () {
    $poll = Poll::create(['created_by' => $this->teacher->id, 'question' => '2 + 2?']);
    $options = $poll->options()->createMany([['label' => 'Three'], ['label' => 'Four']]);
    $poll->update(['correct_option_id' => $options[1]->id]);
    PollVote::create(['poll_id' => $poll->id, 'poll_option_id' => $options[1]->id, 'user_id' => $this->student->id]);
    PollVote::create(['poll_id' => $poll->id, 'poll_option_id' => $options[0]->id, 'user_id' => $this->classmate->id]);
    PollVote::create(['poll_id' => $poll->id, 'poll_option_id' => $options[1]->id, 'user_id' => $this->other->id]);

    expect($poll->sectionResults()->all())->toBe([
        ['label' => 'Grade 8 · Section A', 'answered' => 1, 'correct' => 1, 'percent' => 100],
        ['label' => 'Grade 10 · Section B', 'answered' => 2, 'correct' => 1, 'percent' => 50],
    ]);
    $this->actingAs($this->teacher)->get(route('polls.index'))->assertSee('Results by section')->assertSee('Grade 10 · Section B');
    $this->actingAs($this->student)->get(route('polls.index'))->assertDontSee('Results by section');
});

// ---- Read receipts -------------------------------------------------------------------

test('announcements count which students in the audience have seen them', function () {
    $post = tfaAnnouncement($this->teacher);

    $this->actingAs($this->student)->get(route('dashboard'))->assertSee('Bring your permission slips');
    $this->actingAs($this->other)->get(route('dashboard')); // not in Grade 10 B: doesn't count
    $this->actingAs($this->admin)->get(route('dashboard')); // staff views aren't recorded

    expect(DB::table('post_views')->where('post_id', $post->id)->pluck('user_id')->all())->toBe([$this->student->id]);
    $this->actingAs($this->teacher)->get(route('dashboard'))->assertSee('Seen by 1 of 2 students in Grade 10 · Section B');
    $this->actingAs($this->teacher)->get(route('posts.show', $post))->assertSee('Not seen yet')->assertSee('Cleo Classmate');
});

test('only the author and administrators see read receipts', function () {
    $post = tfaAnnouncement($this->teacher);

    $this->actingAs($this->student)->get(route('posts.show', $post))->assertDontSee('Seen by')->assertDontSee('Not seen yet');
    $this->actingAs($this->admin)->get(route('posts.show', $post))->assertSee('Seen by 1 of 2 students');
});

// ---- Scheduled posts -----------------------------------------------------------------

test('staff can schedule a post that stays hidden until its time', function () {
    $when = now()->addDay()->setTime(7, 0);
    $this->actingAs($this->teacher)->post(route('posts.store'), ['body' => 'Monday reminder', 'visibility' => 'public', 'publish_at' => $when->format('Y-m-d\TH:i')])
        ->assertRedirect()->assertSessionHas('status', fn ($status) => str_contains($status, 'Scheduled for'));

    $post = Post::sole();
    expect($post->isScheduled())->toBeTrue();
    $this->actingAs($this->student)->get(route('dashboard'))->assertDontSee('Monday reminder');
    $this->actingAs($this->student)->get(route('posts.show', $post))->assertNotFound();
    $this->actingAs($this->teacher)->get(route('dashboard'))->assertSee('Monday reminder')->assertSee('Scheduled');

    $this->travelTo($when->copy()->addMinute());
    $this->actingAs($this->student)->get(route('dashboard'))->assertSee('Monday reminder');
});

test('students cannot schedule posts and times must be in the next 60 days', function () {
    $this->actingAs($this->student)->post(route('posts.store'), ['body' => 'Later', 'visibility' => 'public', 'publish_at' => now()->addDay()->format('Y-m-d\TH:i')]);
    expect(Post::sole()->publish_at)->toBeNull();

    $this->actingAs($this->teacher)->post(route('posts.store'), ['body' => 'Too far', 'visibility' => 'public', 'publish_at' => now()->addDays(61)->format('Y-m-d\TH:i')])
        ->assertSessionHasErrors('publish_at');
});

test('a scheduled post can go out now', function () {
    $post = tfaPost($this->teacher, ['publish_at' => now()->addDays(2)]);

    $this->actingAs($this->student)->patch(route('posts.publish-now', $post))->assertForbidden();
    $this->actingAs($this->teacher)->patch(route('posts.publish-now', $post))->assertRedirect(route('dashboard'));

    expect($post->fresh()->isScheduled())->toBeFalse();
    $this->actingAs($this->student)->get(route('dashboard'))->assertSee('Field trip on Friday!');
});

// ---- Pinned announcements ------------------------------------------------------------

test('announcements are pinned for a week by default and then drop back into the feed', function () {
    $this->actingAs($this->teacher)->post(route('posts.store'), ['body' => 'Exam week!', 'visibility' => 'public', 'is_announcement' => 1]);
    $post = Post::sole();
    expect($post->isPinnedNow())->toBeTrue()
        ->and($post->pinned_until->toDateString())->toBe(now()->addDays(7)->toDateString());

    $this->travel(8)->days();
    expect($post->fresh()->isPinnedNow())->toBeFalse()
        ->and(Post::currentlyPinned()->count())->toBe(0);
});

test('the author can change or remove the pin, students cannot', function () {
    $post = tfaAnnouncement($this->teacher, ['is_pinned' => true, 'pinned_until' => now()->addDay()]);

    $this->actingAs($this->student)->postJson(route('posts.pin', $post), ['days' => 14])->assertForbidden();
    $this->actingAs($this->teacher)->postJson(route('posts.pin', $post), ['days' => 14])->assertOk()->assertJson(['pinned' => true]);
    expect($post->fresh()->pinned_until->toDateString())->toBe(now()->addDays(14)->toDateString());

    $this->actingAs($this->teacher)->postJson(route('posts.pin', $post), ['days' => 0])->assertOk()->assertJson(['pinned' => false]);
    expect($post->fresh()->isPinnedNow())->toBeFalse();
    $this->actingAs($this->teacher)->postJson(route('posts.pin', $post), ['days' => 5])->assertStatus(422);
});

// ---- Moderation ----------------------------------------------------------------------

test('a student post is hidden after three different reports until an admin reviews it', function () {
    $post = tfaPost($this->other, ['body' => 'Something rude']);
    $fourth = User::factory()->create();

    tfaReport($this->student, $post);
    tfaReport($this->student, $post); // the same person twice still counts once
    tfaReport($this->classmate, $post);
    expect($post->fresh()->isHidden())->toBeFalse();

    tfaReport($fourth, $post);
    expect($post->fresh()->isHidden())->toBeTrue()
        ->and(ActivityLog::where('action', 'auto_hid_post')->count())->toBe(1);
    $this->actingAs($this->student)->get(route('dashboard'))->assertDontSee('Something rude');
    $this->actingAs($this->other)->get(route('dashboard'))->assertSee('Something rude');
    $this->actingAs($this->admin)->get(route('admin.reports'))->assertSee('Hidden automatically');

    // Closed without removing it: it comes back.
    foreach (Report::where('status', 'open')->get() as $report) {
        $this->actingAs($this->admin)->patch(route('admin.reports.update', $report), ['status' => 'dismissed']);
    }
    expect($post->fresh()->isHidden())->toBeFalse();
});

test('posts by teachers are never hidden automatically', function () {
    $post = tfaPost($this->teacher);
    foreach ([$this->student, $this->classmate, $this->other] as $reporter) {
        tfaReport($reporter, $post);
    }

    expect($post->fresh()->isHidden())->toBeFalse();
});

test('closing a report can send a ready-made or custom reply', function () {
    Notification::fake();
    $post = tfaPost($this->other);
    tfaReport($this->student, $post);
    $report = Report::sole();

    $this->actingAs($this->admin)->patch(route('admin.reports.update', $report), ['status' => 'resolved', 'reply' => 'custom'])
        ->assertSessionHasErrors('reply_text');
    $this->actingAs($this->admin)->patch(route('admin.reports.update', $report), ['status' => 'resolved', 'reply' => 'spoke'])
        ->assertSessionHasNoErrors();

    expect($report->fresh()->response)->toBe(config('moderation.replies.spoke'));
    Notification::assertSentTo($this->student, ReportOutcomeNotification::class,
        fn ($notification) => str_contains($notification->toArray($this->student)['message'], 'We spoke with the person involved.'));
    $this->actingAs($this->admin)->get(route('admin.reports', ['status' => 'resolved']))->assertSee('Reply sent:');
});

// ---- Emergency alert -----------------------------------------------------------------

test('an emergency alert shows on every page until it is cleared', function () {
    $this->actingAs($this->student)->post(route('admin.emergency-alert.store'), ['message' => 'Nope'])->assertForbidden();

    $this->actingAs($this->admin)->post(route('admin.emergency-alert.store'), ['message' => 'Lockdown drill at 10 AM. Stay in your classroom.'])
        ->assertRedirect();
    EmergencyAlert::flush();

    $this->actingAs($this->student)->get(route('dashboard'))->assertSee('data-emergency-alert', false)->assertSee('Lockdown drill at 10 AM.');
    $this->actingAs($this->student)->get(route('events.index'))->assertSee('Lockdown drill at 10 AM.');
    auth()->logout();
    $this->get('/')->assertSee('Lockdown drill at 10 AM.');

    $this->actingAs($this->admin)->delete(route('admin.emergency-alert.destroy'))->assertRedirect();
    EmergencyAlert::flush();
    $this->actingAs($this->student)->get(route('dashboard'))->assertDontSee('data-emergency-alert', false);
});

test('an emergency alert with an end time goes away by itself', function () {
    $this->actingAs($this->admin)->post(route('admin.emergency-alert.store'), ['message' => 'Early dismissal', 'until' => now()->addHour()->format('Y-m-d\TH:i')]);
    EmergencyAlert::flush();
    expect(EmergencyAlert::current()['message'])->toBe('Early dismissal');

    $this->travel(2)->hours();
    EmergencyAlert::flush();
    expect(EmergencyAlert::current())->toBeNull();
    $this->actingAs($this->student)->get(route('dashboard'))->assertDontSee('Early dismissal');
});

// ---- School calendar -----------------------------------------------------------------

test('admins add holidays and exam weeks to the school calendar', function () {
    $start = now()->startOfMonth()->addDays(9);
    $this->actingAs($this->student)->post(route('admin.school-dates.store'), ['title' => 'Nope', 'kind' => 'holiday', 'starts_on' => $start->toDateString()])
        ->assertForbidden();

    $this->actingAs($this->admin)->post(route('admin.school-dates.store'), [
        'title' => 'Midterm exams', 'kind' => 'exam', 'starts_on' => $start->toDateString(), 'ends_on' => $start->copy()->addDays(4)->toDateString(),
    ])->assertRedirect();

    $date = SchoolDate::sole();
    expect($date->covers($start->copy()->addDays(2)))->toBeTrue()->and($date->covers($start->copy()->addDays(5)))->toBeFalse();
    $this->actingAs($this->student)->get(route('events.index', ['month' => $start->format('Y-m')]))
        ->assertSee('data-school-date', false)->assertSee('Midterm exams');

    $this->actingAs($this->admin)->delete(route('admin.school-dates.destroy', $date))->assertRedirect();
    expect(SchoolDate::count())->toBe(0);
});

test('a school date cannot end before it starts', function () {
    $this->actingAs($this->admin)->post(route('admin.school-dates.store'), [
        'title' => 'Break', 'kind' => 'holiday', 'starts_on' => '2027-01-10', 'ends_on' => '2027-01-05',
    ])->assertSessionHasErrors('ends_on');
});

// ---- Clubs directory -----------------------------------------------------------------

test('the clubs page lists official groups with their officers and meeting times', function () {
    $club = SchoolGroup::create(['owner_id' => $this->teacher->id, 'name' => 'Robotics Club', 'type' => 'club', 'is_private' => false, 'is_official' => true, 'meeting_times' => 'Fridays 3 PM, Room 204']);
    GroupMember::create(['group_id' => $club->id, 'user_id' => $this->teacher->id, 'role' => 'owner', 'status' => 'approved']);
    GroupMember::create(['group_id' => $club->id, 'user_id' => $this->student->id, 'role' => 'member', 'status' => 'approved', 'officer_title' => 'President']);
    SchoolGroup::create(['owner_id' => $this->other->id, 'name' => 'Unofficial Hangout', 'type' => 'general', 'is_private' => false]);

    $this->actingAs($this->classmate)->get(route('clubs.index'))
        ->assertSee('Robotics Club')->assertSee('Fridays 3 PM, Room 204')->assertSee('President')->assertSee('Sam Student')
        ->assertDontSee('Unofficial Hangout');
    $this->actingAs($this->student)->get(route('groups.show', $club))->assertSee('Official')->assertSee('President');
});

test('only admins can mark a group official', function () {
    $this->actingAs($this->teacher)->post(route('groups.store'), ['name' => 'Chess', 'type' => 'club', 'is_official' => 1]);
    expect(SchoolGroup::where('name', 'Chess')->sole()->is_official)->toBeFalse();

    $this->actingAs($this->admin)->post(route('groups.store'), ['name' => 'Choir', 'type' => 'club', 'is_official' => 1, 'meeting_times' => 'Tuesdays']);
    expect(SchoolGroup::where('name', 'Choir')->sole())->is_official->toBeTrue()->meeting_times->toBe('Tuesdays');
});

test('group managers name officers from the members', function () {
    $club = SchoolGroup::create(['owner_id' => $this->teacher->id, 'name' => 'Drama', 'type' => 'club', 'is_private' => false]);
    GroupMember::create(['group_id' => $club->id, 'user_id' => $this->teacher->id, 'role' => 'owner', 'status' => 'approved']);
    GroupMember::create(['group_id' => $club->id, 'user_id' => $this->student->id, 'role' => 'member', 'status' => 'approved']);

    $this->actingAs($this->student)->patch(route('groups.officers.update', $club), ['member_id' => $this->student->id, 'officer_title' => 'Boss'])->assertForbidden();
    $this->actingAs($this->teacher)->patch(route('groups.officers.update', $club), ['member_id' => $this->other->id, 'officer_title' => 'Treasurer'])
        ->assertSessionHasErrors('member_id');
    $this->actingAs($this->teacher)->patch(route('groups.officers.update', $club), ['member_id' => $this->student->id, 'officer_title' => 'Treasurer'])
        ->assertSessionHas('status', 'Sam Student is now Treasurer.');
    expect(GroupMember::where('user_id', $this->student->id)->value('officer_title'))->toBe('Treasurer');

    $this->actingAs($this->teacher)->patch(route('groups.officers.update', $club), ['member_id' => $this->student->id, 'officer_title' => ''])
        ->assertSessionHas('status', 'Sam Student is no longer an officer.');
});

// ---- Yearly wrap-up ------------------------------------------------------------------

test('the wrap-up counts this year and gives badges', function () {
    $post = tfaPost($this->student);
    Like::create(['user_id' => $this->classmate->id, 'likeable_type' => Post::class, 'likeable_id' => $post->id, 'reaction' => 'haha']);
    Comment::create(['user_id' => $this->student->id, 'post_id' => $post->id, 'body' => 'See you there']);
    tfaPost($this->other); // someone else's: not counted

    $wrap = WrapUp::for($this->student, (int) now()->year);
    expect($wrap['stats']['posts'])->toBe(1)
        ->and($wrap['stats']['reactions_received'])->toBe(1)
        ->and($wrap['stats']['comments'])->toBe(1);

    $this->actingAs($this->student)->get(route('wrap-up', now()->year))
        ->assertOk()->assertSee('data-wrap-up', false)->assertSee('First post')->assertSee('data-badge-earned', false);
});

test('the wrap-up only covers years someone has been here', function () {
    $this->actingAs($this->student)->get(route('wrap-up', now()->year - 5))->assertNotFound();
    $this->actingAs($this->student)->get(route('wrap-up', now()->year + 1))->assertNotFound();
    $this->actingAs($this->student)->get(route('wrap-up'))->assertOk();
});
