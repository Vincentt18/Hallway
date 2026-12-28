<?php

use App\Models\BannedWord;
use App\Models\Event;
use App\Models\GroupMember;
use App\Models\GroupTask;
use App\Models\Like;
use App\Models\Post;
use App\Models\Question;
use App\Models\Report;
use App\Models\SchoolGroup;
use App\Models\TutoringPost;
use App\Models\User;
use App\Notifications\PostActivityNotification;
use App\Notifications\QuestionAnsweredNotification;
use App\Notifications\QuestionAskedNotification;
use App\Notifications\TutoringMatchNotification;
use App\Support\EventCalendar;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Ada Admin']);
    $this->teacher = User::factory()->create(['role' => 'teacher', 'name' => 'Tess Teacher']);
    $this->student = User::factory()->create(['name' => 'Sam Student', 'grade' => 'Grade 9']);
    $this->other = User::factory()->create(['name' => 'Olive Other', 'grade' => 'Grade 10']);
});

function stfGroup(User $owner, array $members = [], array $attributes = []): SchoolGroup
{
    $group = SchoolGroup::create(['owner_id' => $owner->id, 'name' => 'Science Squad', 'type' => 'club', 'is_private' => false, ...$attributes]);
    GroupMember::create(['group_id' => $group->id, 'user_id' => $owner->id, 'role' => 'owner', 'status' => 'approved']);
    foreach ($members as $member) {
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => 'member', 'status' => 'approved']);
    }

    return $group;
}

function stfPost(User $author, array $attributes = []): Post
{
    return Post::create(['user_id' => $author->id, 'body' => 'Field trip on Friday!', 'visibility' => 'public', ...$attributes]);
}

function stfBlock(User $blocker, User $blocked): void
{
    DB::table('user_blocks')->insert(['blocker_id' => $blocker->id, 'blocked_id' => $blocked->id, 'created_at' => now(), 'updated_at' => now()]);
}

// ---- Group to-do list ------------------------------------------------------------------

test('group members add tasks with a due date and see them on the group page', function () {
    $group = stfGroup($this->teacher, [$this->student]);

    $this->actingAs($this->student)->post(route('groups.tasks.store', $group), ['title' => 'Finish slides', 'due_on' => today()->addDays(2)->toDateString()])
        ->assertRedirect(route('groups.show', $group).'#tasks');

    $task = GroupTask::sole();
    expect($task->user_id)->toBe($this->student->id)->and($task->due_on->toDateString())->toBe(today()->addDays(2)->toDateString());
    $this->actingAs($this->teacher)->get(route('groups.show', $group))
        ->assertOk()->assertSee('data-group-tasks', false)->assertSee('Finish slides')->assertSee('Added by Sam Student');
});

test('people outside the group can neither see nor change its to-do list', function () {
    $group = stfGroup($this->teacher, [$this->student]);
    $task = GroupTask::create(['group_id' => $group->id, 'user_id' => $this->student->id, 'title' => 'Secret plan']);

    $this->actingAs($this->other)->get(route('groups.show', $group))->assertOk()->assertDontSee('data-group-tasks', false)->assertDontSee('Secret plan');
    $this->actingAs($this->other)->post(route('groups.tasks.store', $group), ['title' => 'Sneaky'])->assertForbidden();
    $this->actingAs($this->other)->patch(route('groups.tasks.toggle', $task))->assertForbidden();
    $this->actingAs($this->other)->delete(route('groups.tasks.destroy', $task))->assertForbidden();

    // Someone still waiting to be approved isn't a member yet either.
    GroupMember::create(['group_id' => $group->id, 'user_id' => $this->other->id, 'role' => 'member', 'status' => 'pending']);
    $this->actingAs($this->other)->post(route('groups.tasks.store', $group), ['title' => 'Sneaky'])->assertForbidden();
    expect(GroupTask::count())->toBe(1);
});

test('any member ticks a task off and back on, and the page says who did it', function () {
    $group = stfGroup($this->teacher, [$this->student, $this->other]);
    $task = GroupTask::create(['group_id' => $group->id, 'user_id' => $this->student->id, 'title' => 'Print posters']);

    $this->actingAs($this->other)->patch(route('groups.tasks.toggle', $task))->assertRedirect(route('groups.show', $group).'#tasks');
    expect($task->fresh()->isDone())->toBeTrue()->and($task->fresh()->done_by)->toBe($this->other->id);
    $this->actingAs($this->student)->get(route('groups.show', $group))->assertSee('Recently done (1)')->assertSee('Done by Olive Other')->assertSee('All done. Nice work!');

    $this->actingAs($this->student)->patch(route('groups.tasks.toggle', $task));
    expect($task->fresh()->done_at)->toBeNull()->and($task->fresh()->done_by)->toBeNull();
});

test('people delete their own tasks, and the group owner deletes anyone\'s', function () {
    $group = stfGroup($this->teacher, [$this->student, $this->other]);
    $mine = GroupTask::create(['group_id' => $group->id, 'user_id' => $this->student->id, 'title' => 'Mine']);
    $theirs = GroupTask::create(['group_id' => $group->id, 'user_id' => $this->other->id, 'title' => 'Theirs']);

    $this->actingAs($this->student)->delete(route('groups.tasks.destroy', $theirs))->assertForbidden();
    $this->actingAs($this->student)->get(route('groups.show', $group))->assertSee('aria-label="Delete Mine"', false)->assertDontSee('aria-label="Delete Theirs"', false);
    $this->actingAs($this->student)->delete(route('groups.tasks.destroy', $mine))->assertRedirect();
    $this->actingAs($this->teacher)->delete(route('groups.tasks.destroy', $theirs))->assertRedirect();
    expect(GroupTask::count())->toBe(0);

    // Moderators can tidy the list too.
    $task = GroupTask::create(['group_id' => $group->id, 'user_id' => $this->other->id, 'title' => 'Old']);
    GroupMember::where('group_id', $group->id)->where('user_id', $this->student->id)->update(['role' => 'moderator']);
    $this->actingAs($this->student)->delete(route('groups.tasks.destroy', $task))->assertRedirect();
    expect(GroupTask::count())->toBe(0);
});

test('tasks are checked for banned words and capped, and late ones say so', function () {
    $group = stfGroup($this->teacher, [$this->student]);
    BannedWord::create(['word' => 'darn', 'severity' => 'block']);
    BannedWord::forgetCache();

    $this->actingAs($this->student)->post(route('groups.tasks.store', $group), ['title' => 'darn slides'])->assertSessionHasErrors('title');
    $this->actingAs($this->student)->post(route('groups.tasks.store', $group), ['title' => ''])->assertSessionHasErrors('title');
    $this->actingAs($this->student)->post(route('groups.tasks.store', $group), ['title' => 'Later', 'due_on' => today()->addYears(5)->toDateString()])->assertSessionHasErrors('due_on');

    GroupTask::insert(collect(range(1, 50))->map(fn ($i) => ['group_id' => $group->id, 'user_id' => $this->student->id, 'title' => 'Task '.$i, 'created_at' => now(), 'updated_at' => now()])->all());
    $this->actingAs($this->student)->post(route('groups.tasks.store', $group), ['title' => 'One more'])->assertSessionHasErrors('title');

    $late = new GroupTask(['title' => 'Essay', 'due_on' => today()->subDays(3)]);
    $today = new GroupTask(['title' => 'Quiz', 'due_on' => today()]);
    expect($late->isOverdue())->toBeTrue()->and($late->dueLabel())->toBe('Was due '.today()->subDays(3)->format('M j'))
        ->and($today->dueLabel())->toBe('Due today')
        ->and((new GroupTask(['title' => 'x', 'due_on' => today(), 'done_at' => now()]))->isOverdue())->toBeFalse();
});

// ---- Ask a teacher ---------------------------------------------------------------------

test('a student asks a teacher anonymously, and only administrators see who asked', function () {
    Notification::fake();
    $this->actingAs($this->student)->post(route('questions.store'), [
        'teacher_id' => $this->teacher->id, 'body' => 'Will the test cover chapter 5?', 'is_anonymous' => '1',
    ])->assertRedirect(route('questions.index'))->assertSessionHas('cleared_draft', 'question');

    $question = Question::sole();
    expect($question->is_anonymous)->toBeTrue()->and($question->user_id)->toBe($this->student->id);
    Notification::assertSentTo($this->teacher, QuestionAskedNotification::class, function ($notification) {
        $data = $notification->toArray($this->teacher);

        return str_starts_with($data['message'], 'A student asked you') && ! str_contains($data['message'], 'Sam');
    });

    $this->actingAs($this->teacher)->get(route('questions.index'))
        ->assertOk()->assertSee('Will the test cover chapter 5?')->assertSee('A student asked')->assertDontSee('Sam Student');
    $this->actingAs($this->admin)->get(route('questions.index'))
        ->assertSee('data-unanswered-questions', false)->assertSee('Sam Student')->assertSee('(anonymously)');
    // Other students don't see unanswered questions at all.
    $this->actingAs($this->other)->get(route('questions.index'))->assertDontSee('Will the test cover chapter 5?');
});

test('the teacher answers, the asker is told, and everyone can read it without the asker\'s name', function () {
    Notification::fake();
    $question = Question::create(['user_id' => $this->student->id, 'teacher_id' => $this->teacher->id, 'is_anonymous' => true, 'body' => 'Is homework graded?']);
    $otherTeacher = User::factory()->create(['role' => 'teacher']);

    $this->actingAs($otherTeacher)->patch(route('questions.answer', $question), ['answer' => 'No'])->assertForbidden();
    $this->actingAs($this->student)->patch(route('questions.answer', $question), ['answer' => 'No'])->assertForbidden();
    $this->actingAs($this->teacher)->patch(route('questions.answer', $question), ['answer' => 'Yes, 10% of the grade.'])
        ->assertRedirect(route('questions.index').'#question-'.$question->id);

    expect($question->fresh()->isAnswered())->toBeTrue();
    Notification::assertSentTo($this->student, QuestionAnsweredNotification::class);
    $this->actingAs($this->other)->get(route('questions.index'))
        ->assertSee('Is homework graded?')->assertSee('Yes, 10% of the grade.')->assertSee('A student asked')->assertDontSee('Sam Student');
    $this->actingAs($this->student)->get(route('questions.index'))->assertSee('You asked (without your name)');

    // Editing the answer doesn't notify again.
    $this->actingAs($this->teacher)->patch(route('questions.answer', $question), ['answer' => 'Yes, 15%.']);
    Notification::assertSentToTimes($this->student, QuestionAnsweredNotification::class, 1);
    expect($question->fresh()->answer)->toBe('Yes, 15%.');
});

test('a question asked by name shows the name, and teachers see how many are waiting', function () {
    $this->actingAs($this->student)->post(route('questions.store'), ['teacher_id' => $this->teacher->id, 'body' => 'Can I retake the quiz?']);
    expect(Question::sole()->is_anonymous)->toBeFalse();

    $this->actingAs($this->teacher)->get(route('questions.index'))->assertSee('Sam Student asked');
    $this->actingAs($this->teacher)->getJson(route('badges'))->assertJson(['questions' => 1]);
    $this->actingAs($this->student)->getJson(route('badges'))->assertJson(['questions' => 0]);
});

test('questions only go to teachers, not to students or teachers who blocked the asker', function () {
    $this->actingAs($this->student)->post(route('questions.store'), ['teacher_id' => $this->other->id, 'body' => 'Hi'])->assertSessionHasErrors('teacher_id');
    $this->actingAs($this->student)->post(route('questions.store'), ['teacher_id' => $this->teacher->id, 'body' => ''])->assertSessionHasErrors('body');
    stfBlock($this->teacher, $this->student);
    $this->actingAs($this->student)->post(route('questions.store'), ['teacher_id' => $this->teacher->id, 'body' => 'Hi'])->assertSessionHasErrors('teacher_id');
    $this->actingAs($this->student)->get(route('questions.index'))->assertDontSee('<option value="'.$this->teacher->id.'"', false);
    expect(Question::count())->toBe(0);
});

test('askers withdraw unanswered questions, teachers remove ones not for them, and others can\'t', function () {
    $waiting = Question::create(['user_id' => $this->student->id, 'teacher_id' => $this->teacher->id, 'body' => 'Waiting']);
    $answered = Question::create(['user_id' => $this->student->id, 'teacher_id' => $this->teacher->id, 'body' => 'Done', 'answer' => 'Ok', 'answered_at' => now()]);

    $this->actingAs($this->other)->delete(route('questions.destroy', $waiting))->assertForbidden();
    $this->actingAs($this->student)->delete(route('questions.destroy', $answered))->assertForbidden();
    $this->actingAs($this->student)->delete(route('questions.destroy', $waiting))->assertRedirect();
    $this->actingAs($this->teacher)->delete(route('questions.destroy', $answered))->assertRedirect();
    expect(Question::count())->toBe(0)->and(Question::withTrashed()->count())->toBe(2);
});

test('questions can be reported, but only by people who can see them', function () {
    $waiting = Question::create(['user_id' => $this->student->id, 'teacher_id' => $this->teacher->id, 'body' => 'Rude question']);

    $this->actingAs($this->other)->postJson(route('reports.store'), ['type' => 'question', 'id' => $waiting->id, 'reason' => 'Bullying'])->assertStatus(422);
    $this->actingAs($this->teacher)->postJson(route('reports.store'), ['type' => 'question', 'id' => $waiting->id, 'reason' => 'Bullying'])->assertOk();
    $this->actingAs($this->student)->postJson(route('reports.store'), ['type' => 'question', 'id' => $waiting->id, 'reason' => 'x'])->assertStatus(422);

    $report = Report::sole();
    expect($report->contentOwner()->id)->toBe($this->student->id);
    $this->actingAs($this->admin)->get(route('admin.reports'))->assertOk()->assertSee('Question to a teacher')->assertSee('Rude question')->assertSee('asked Tess Teacher (anonymously)', false);
});

// ---- Tutoring board --------------------------------------------------------------------

test('asking for help tells people who offered help with that subject', function () {
    Notification::fake();
    $helper = User::factory()->create(['name' => 'Hana Helper']);
    $wrongSubject = User::factory()->create();
    $closed = User::factory()->create();
    $blocked = User::factory()->create();
    TutoringPost::create(['user_id' => $helper->id, 'kind' => 'offer', 'subject' => 'Math']);
    TutoringPost::create(['user_id' => $wrongSubject->id, 'kind' => 'offer', 'subject' => 'English']);
    TutoringPost::create(['user_id' => $closed->id, 'kind' => 'offer', 'subject' => 'Math', 'closed_at' => now()]);
    TutoringPost::create(['user_id' => $blocked->id, 'kind' => 'offer', 'subject' => 'Math']);
    TutoringPost::create(['user_id' => $this->other->id, 'kind' => 'request', 'subject' => 'Math']); // same kind: no match
    stfBlock($this->student, $blocked);

    $this->actingAs($this->student)->post(route('tutoring.store'), ['kind' => 'request', 'subject' => 'Math', 'body' => 'Fractions, please'])
        ->assertRedirect(route('tutoring.index'))
        ->assertSessionHas('status', 'Posted. We let 1 person who offered to help with Math know.');

    Notification::assertSentTo($helper, TutoringMatchNotification::class, fn ($n) => $n->toArray($helper)['message'] === 'Sam Student needs help with Math, and you offered to help.');
    Notification::assertNotSentTo([$wrongSubject, $closed, $blocked, $this->other], TutoringMatchNotification::class);
});

test('the board lists your posts with who matches, and filters by subject and kind', function () {
    $helper = User::factory()->create(['name' => 'Hana Helper']);
    $offer = TutoringPost::create(['user_id' => $helper->id, 'kind' => 'offer', 'subject' => 'Chemistry', 'body' => 'Free at lunch']);
    $history = TutoringPost::create(['user_id' => $this->other->id, 'kind' => 'request', 'subject' => 'History']);
    TutoringPost::create(['user_id' => $this->student->id, 'kind' => 'request', 'subject' => 'Chemistry']);

    $this->actingAs($this->student)->get(route('tutoring.index'))
        ->assertOk()->assertSee('Your posts and matches')->assertSee('data-tutoring-matches', false)->assertSee('Hana Helper')->assertSee('Free at lunch');
    $card = fn (TutoringPost $post) => 'data-tutoring-card="'.$post->id.'"';
    $this->actingAs($this->student)->get(route('tutoring.index', ['subject' => 'History']))
        ->assertSee($card($history), false)->assertDontSee($card($offer), false);
    $this->actingAs($this->student)->get(route('tutoring.index', ['kind' => 'offer']))
        ->assertSee($card($offer), false)->assertDontSee($card($history), false);
    // Blocked people's posts don't show, on the board or as matches.
    stfBlock($helper, $this->student);
    $this->actingAs($this->student)->get(route('tutoring.index'))->assertDontSee('Hana Helper')->assertDontSee($card($offer), false);
});

test('one open post per subject and kind, closing and reopening, owners only', function () {
    $post = TutoringPost::create(['user_id' => $this->student->id, 'kind' => 'offer', 'subject' => 'Physics']);

    $this->actingAs($this->student)->post(route('tutoring.store'), ['kind' => 'offer', 'subject' => 'Physics'])->assertSessionHasErrors('subject');
    $this->actingAs($this->student)->post(route('tutoring.store'), ['kind' => 'offer', 'subject' => 'Astrology'])->assertSessionHasErrors('subject');
    $this->actingAs($this->other)->patch(route('tutoring.status', $post), ['status' => 'closed'])->assertForbidden();
    $this->actingAs($this->other)->delete(route('tutoring.destroy', $post))->assertForbidden();

    $this->actingAs($this->student)->patch(route('tutoring.status', $post), ['status' => 'closed'])->assertRedirect();
    expect($post->fresh()->isOpen())->toBeFalse();
    $this->actingAs($this->other)->get(route('tutoring.index'))->assertDontSee('data-tutoring-card="'.$post->id.'"', false);
    $this->actingAs($this->student)->patch(route('tutoring.status', $post), ['status' => 'open']);
    expect($post->fresh()->isOpen())->toBeTrue();

    $this->actingAs($this->other)->postJson(route('reports.store'), ['type' => 'tutoring', 'id' => $post->id, 'reason' => 'Spam'])->assertOk();
    $this->actingAs($this->admin)->delete(route('tutoring.destroy', $post))->assertRedirect();
    expect(TutoringPost::count())->toBe(0);
});

// ---- Add to calendar -------------------------------------------------------------------

test('an event downloads as a calendar file with UTC times, escaped text and folded lines', function () {
    config(['app.timezone' => 'Asia/Manila']);
    date_default_timezone_set('Asia/Manila');
    $event = Event::create([
        'creator_id' => $this->teacher->id,
        'title' => 'Science Fair; Grade 9, 10',
        'description' => "Bring your poster.\nJudging starts at 9.".str_repeat(' Lots of detail here.', 10),
        'location' => 'Gym, Building B',
        'starts_at' => Carbon::parse('2027-02-10 08:00', 'Asia/Manila'),
    ]);

    $response = $this->actingAs($this->student)->get(route('events.calendar', $event))->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
        ->assertHeader('Content-Disposition', 'attachment; filename="science-fair-grade-9-10.ics"');
    $ics = $response->getContent();
    $google = EventCalendar::googleUrl($event->fresh());
    date_default_timezone_set('UTC');

    expect($ics)->toStartWith("BEGIN:VCALENDAR\r\n")->toEndWith("END:VCALENDAR\r\n")
        ->toContain("DTSTART:20270210T000000Z\r\n")
        ->toContain("DTEND:20270210T010000Z\r\n") // no end time: an hour long
        ->toContain('SUMMARY:Science Fair\; Grade 9\, 10')
        ->toContain('LOCATION:Gym\, Building B')
        ->toContain('Bring your poster.\nJudging')
        ->toContain('UID:event-'.$event->id.'@')
        ->toContain('TRIGGER:-PT1H');
    foreach (explode("\r\n", $ics) as $line) {
        expect(strlen($line))->toBeLessThanOrEqual(75);
    }
    // Unfolding gives back the whole description.
    expect(str_replace("\r\n ", '', $ics))->toContain(str_repeat(' Lots of detail here.', 10));

    expect($google)->toStartWith('https://calendar.google.com/calendar/render?action=TEMPLATE')
        ->toContain('dates=20270210T000000Z%2F20270210T010000Z');
    $this->actingAs($this->student)->get(route('events.show', $event))->assertSee('data-add-to-calendar', false)->assertSee(route('events.calendar', $event));
});

// ---- Saved posts -----------------------------------------------------------------------

test('saving a post puts it on the Saved page, newest saved first, and saving again takes it off', function () {
    $first = stfPost($this->other, ['body' => 'First post']);
    $second = stfPost($this->other, ['body' => 'Second post']);

    $this->actingAs($this->student)->postJson(route('posts.save', $first))->assertOk()->assertJson(['saved' => true]);
    $this->travel(1)->minutes();
    $this->actingAs($this->student)->postJson(route('posts.save', $second))->assertOk()->assertJson(['saved' => true]);

    $this->actingAs($this->student)->get(route('saved.index'))->assertOk()->assertSeeInOrder(['Second post', 'First post'])->assertSee('aria-label="Save post"', false);
    $this->actingAs($this->student)->get(route('dashboard'))->assertSee('data-save-post="'.$first->id.'" aria-pressed="true"', false);

    $this->actingAs($this->student)->postJson(route('posts.save', $first))->assertJson(['saved' => false]);
    $this->actingAs($this->student)->get(route('saved.index'))->assertDontSee('First post');
    $this->actingAs($this->other)->get(route('saved.index'))->assertSee('Nothing saved yet');
});

test('you can\'t save a post you can\'t see, and saved posts you lose access to drop off', function () {
    $hidden = stfPost($this->other, ['body' => 'Friends only post', 'visibility' => 'friends']);
    $this->actingAs($this->student)->postJson(route('posts.save', $hidden))->assertForbidden();

    $post = stfPost($this->other, ['body' => 'Soon deleted']);
    $this->actingAs($this->student)->postJson(route('posts.save', $post))->assertOk();
    $post->delete();
    $this->actingAs($this->student)->get(route('saved.index'))->assertOk()->assertDontSee('Soon deleted');
});

// ---- Reactions -------------------------------------------------------------------------

test('people react with an emoji, change it, and take it away, and counts are per reaction', function () {
    $post = stfPost($this->other);

    $this->actingAs($this->student)->postJson(route('posts.like', $post), ['reaction' => 'haha'])
        ->assertOk()->assertJson(['liked' => true, 'reaction' => 'haha', 'count' => 1, 'reactions' => [['reaction' => 'haha', 'emoji' => '😂', 'count' => 1]]]);
    $this->actingAs($this->admin)->postJson(route('posts.like', $post), ['reaction' => 'wow'])->assertJson(['count' => 2]);
    $this->actingAs($this->student)->postJson(route('posts.like', $post), ['reaction' => 'like'])
        ->assertJson(['reaction' => 'like', 'count' => 2, 'reactions' => [['reaction' => 'like', 'count' => 1], ['reaction' => 'wow', 'count' => 1]]]);
    expect(Like::where('user_id', $this->student->id)->count())->toBe(1);

    // The same reaction again takes it away.
    $this->actingAs($this->student)->postJson(route('posts.like', $post), ['reaction' => 'like'])->assertJson(['liked' => false, 'reaction' => null, 'count' => 1]);
    $this->actingAs($this->student)->postJson(route('posts.like', $post), ['reaction' => 'angry'])->assertStatus(422);

    $this->actingAs($this->student)->get(route('posts.show', $post))->assertSee('data-reaction-summary', false)->assertSee('😮</span> 1', false);
});

test('the heart button still works like before: a heart, or takes any reaction away', function () {
    $post = stfPost($this->other);

    $this->actingAs($this->student)->postJson(route('posts.like', $post))->assertJson(['liked' => true, 'reaction' => 'love', 'count' => 1]);
    $this->actingAs($this->student)->postJson(route('posts.like', $post))->assertJson(['liked' => false, 'count' => 0]);
    $this->actingAs($this->student)->postJson(route('posts.like', $post), ['reaction' => 'wow']);
    $this->actingAs($this->student)->postJson(route('posts.like', $post))->assertJson(['liked' => false, 'count' => 0]);

    // Likes from before reactions existed count as hearts.
    DB::table('likes')->insert(['user_id' => $this->admin->id, 'likeable_id' => $post->id, 'likeable_type' => Post::class, 'created_at' => now(), 'updated_at' => now()]);
    expect(Like::sole()->reaction)->toBe('love');
    $this->actingAs($this->admin)->get(route('posts.show', $post))->assertSee('data-reaction="love" aria-pressed="true"', false)->assertSee('❤️</span> 1', false);
});

test('the author hears about the first reaction only, with its emoji', function () {
    Notification::fake();
    $post = stfPost($this->other);

    $this->actingAs($this->student)->postJson(route('posts.like', $post), ['reaction' => 'haha']);
    $this->actingAs($this->student)->postJson(route('posts.like', $post), ['reaction' => 'wow']);

    Notification::assertSentToTimes($this->other, PostActivityNotification::class, 1);
    Notification::assertSentTo($this->other, PostActivityNotification::class, fn ($n) => $n->toArray($this->other)['message'] === 'Sam Student reacted 😂 to your post.');
});

test('the data download includes questions, tutoring posts, saved posts and group tasks', function () {
    $group = stfGroup($this->teacher, [$this->student]);
    GroupTask::create(['group_id' => $group->id, 'user_id' => $this->student->id, 'title' => 'Bring markers']);
    Question::create(['user_id' => $this->student->id, 'teacher_id' => $this->teacher->id, 'body' => 'My question']);
    TutoringPost::create(['user_id' => $this->student->id, 'kind' => 'offer', 'subject' => 'Music']);
    $this->student->savedPosts()->attach(stfPost($this->other, ['body' => 'Worth keeping'])->id);

    $response = $this->actingAs($this->student)->withSession(['auth.password_confirmed_at' => time()])->get(route('profile.export'))->assertOk();
    $zip = new ZipArchive;
    $zip->open($response->baseResponse->getFile()->getPathname());

    expect(json_decode($zip->getFromName('questions.json'), true)[0]['question'])->toBe('My question')
        ->and(json_decode($zip->getFromName('tutoring.json'), true)[0]['post'])->toBe('Can help with Music')
        ->and(json_decode($zip->getFromName('saved-posts.json'), true)[0]['post'])->toBe('Worth keeping')
        ->and(json_decode($zip->getFromName('group-tasks.json'), true)[0])->toMatchArray(['task' => 'Bring markers', 'group' => 'Science Squad']);
    $zip->close();
});

test('the new pages are in the menu and load', function () {
    $this->actingAs($this->student)->get(route('dashboard'))
        ->assertSee(route('questions.index'))->assertSee(route('tutoring.index'))->assertSee(route('saved.index'));
    foreach (['questions.index', 'tutoring.index', 'saved.index'] as $route) {
        $this->actingAs($this->student)->get(route($route))->assertOk();
        $this->actingAs($this->teacher)->get(route($route))->assertOk();
        $this->actingAs($this->admin)->get(route($route))->assertOk();
    }
});

test('guests are sent to log in', function () {
    foreach (['questions.index', 'tutoring.index', 'saved.index'] as $route) {
        $this->get(route($route))->assertRedirect(route('login'));
    }
});
