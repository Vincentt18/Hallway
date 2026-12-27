<?php

use App\Models\BannedWord;
use App\Models\Comment;
use App\Models\ContentFlag;
use App\Models\Event;
use App\Models\GroupFile;
use App\Models\GroupMember;
use App\Models\LostFoundItem;
use App\Models\Poll;
use App\Models\Post;
use App\Models\Report;
use App\Models\SchoolGroup;
use App\Models\User;
use App\Notifications\ReportOutcomeNotification;
use App\Support\MailBudget;
use Carbon\CarbonInterface;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

beforeEach(function () {
    $this->student = User::factory()->create(['name' => 'Sam Student']);
    $this->teacher = User::factory()->create(['role' => 'teacher', 'name' => 'Tess Teacher']);
    $this->admin = User::factory()->create(['role' => 'admin']);
});

function srePoll(User $creator, string $question, array $options): Poll
{
    $poll = Poll::create(['created_by' => $creator->id, 'question' => $question]);
    foreach ($options as $label) {
        $poll->options()->create(['label' => $label]);
    }

    return $poll;
}

function sreGroup(User $owner, ?User $member = null): SchoolGroup
{
    $group = SchoolGroup::create(['owner_id' => $owner->id, 'name' => 'Chess Club', 'type' => 'club']);
    GroupMember::create(['group_id' => $group->id, 'user_id' => $owner->id, 'role' => 'owner', 'status' => 'approved']);
    if ($member) {
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => 'member', 'status' => 'approved']);
    }

    return $group;
}

function sreComment(User $author, ?CarbonInterface $at = null): Comment
{
    $post = Post::create(['user_id' => $author->id, 'body' => 'Hello', 'visibility' => 'public']);
    $comment = Comment::create(['post_id' => $post->id, 'user_id' => $author->id, 'body' => 'Grat job']);
    if ($at) {
        $comment->forceFill(['created_at' => $at])->saveQuietly();
    }

    return $comment->fresh();
}

// --- Search -------------------------------------------------------------------------------

test('search finds Lost & found items and polls and links to them', function () {
    $item = LostFoundItem::create(['user_id' => $this->teacher->id, 'title' => 'Blue umbrella', 'description' => 'Left in the gym', 'location' => 'Gym', 'status' => 'found']);
    LostFoundItem::create(['user_id' => $this->teacher->id, 'title' => 'Calculator', 'description' => 'Black', 'status' => 'lost']);
    $poll = srePoll($this->teacher, 'Best day for the field trip?', ['Monday', 'Umbrella day']);
    srePoll($this->teacher, 'Lunch menu?', ['Pizza', 'Rice']);

    $this->actingAs($this->student)->get(route('search', ['q' => 'umbrella']))
        ->assertOk()
        ->assertSee('Blue umbrella')
        ->assertDontSee('Calculator')
        ->assertSee(e(route('lost-found.index', ['status' => 'found', 'q' => 'umbrella'])).'#item-'.$item->id, false)
        ->assertSee('Best day for the field trip?') // matched by one of its answers
        ->assertDontSee('Lunch menu?')
        ->assertSee(route('polls.index', ['q' => 'umbrella']).'#poll-'.$poll->id, false);
});

test('Lost & found and polls can be searched on their own pages', function () {
    LostFoundItem::create(['user_id' => $this->teacher->id, 'title' => 'Blue umbrella', 'description' => 'Left in the gym', 'status' => 'found']);
    LostFoundItem::create(['user_id' => $this->teacher->id, 'title' => 'Calculator', 'description' => 'Near the library', 'status' => 'lost']);
    srePoll($this->teacher, 'Field trip day?', ['Monday', 'Friday']);
    srePoll($this->teacher, 'Lunch menu?', ['Pizza', 'Rice']);

    $this->actingAs($this->student)->get(route('lost-found.index', ['q' => 'library']))
        ->assertSee('Calculator')->assertDontSee('Blue umbrella')
        ->assertSee('value="library"', false);
    $this->get(route('lost-found.index', ['q' => 'nothing-like-this']))->assertSee('Nothing matches “nothing-like-this”');

    $this->get(route('polls.index', ['q' => 'pizza']))->assertSee('Lunch menu?')->assertDontSee('Field trip day?');
    $this->get(route('polls.index', ['q' => 'zzz']))->assertSee('No polls match “zzz”');
});

// --- Reports ------------------------------------------------------------------------------

test('Lost & found items, events, groups and group files can be reported, but not your own', function () {
    $item = LostFoundItem::create(['user_id' => $this->teacher->id, 'title' => 'Wallet', 'description' => 'Brown', 'status' => 'found']);
    $event = Event::create(['creator_id' => $this->teacher->id, 'title' => 'Dance', 'starts_at' => now()->addDay()]);
    $group = sreGroup($this->teacher, $this->student);
    $file = GroupFile::create(['group_id' => $group->id, 'uploaded_by' => $this->teacher->id, 'name' => 'answers.pdf', 'path' => 'group-files/a.pdf', 'mime_type' => 'application/pdf', 'size' => 10]);

    foreach (['lost_found' => $item, 'event' => $event, 'group' => $group, 'group_file' => $file] as $type => $model) {
        $this->actingAs($this->student)
            ->postJson(route('reports.store'), ['type' => $type, 'id' => $model->id, 'reason' => 'Inappropriate'])
            ->assertOk();
        $this->actingAs($this->teacher)
            ->postJson(route('reports.store'), ['type' => $type, 'id' => $model->id, 'reason' => 'Spam'])
            ->assertStatus(422)
            ->assertJson(['message' => "You can't report your own content."]);
    }
    expect(Report::count())->toBe(4)
        ->and(Report::where('reportable_type', GroupFile::class)->first()->contentOwner()->id)->toBe($this->teacher->id);

    // A group's files are only visible to its members.
    $outsider = User::factory()->create();
    $this->actingAs($outsider)
        ->postJson(route('reports.store'), ['type' => 'group_file', 'id' => $file->id, 'reason' => 'Spam'])
        ->assertStatus(422);
});

test('the report buttons show on other people\'s items only', function () {
    $item = LostFoundItem::create(['user_id' => $this->teacher->id, 'title' => 'Wallet', 'description' => 'Brown', 'status' => 'found']);
    $event = Event::create(['creator_id' => $this->teacher->id, 'title' => 'Dance', 'starts_at' => now()->addDay()]);
    $group = sreGroup($this->teacher, $this->student);
    GroupFile::create(['group_id' => $group->id, 'uploaded_by' => $this->teacher->id, 'name' => 'answers.pdf', 'path' => 'group-files/a.pdf', 'mime_type' => 'application/pdf', 'size' => 10]);

    $this->actingAs($this->student)->get(route('lost-found.index'))->assertSee('data-report="lost_found" data-report-id="'.$item->id.'"', false);
    $this->get(route('events.show', $event))->assertSee('data-report="event"', false)->assertSee('Report event');
    $this->get(route('groups.show', $group))->assertSee('data-report="group"', false)->assertSee('data-report="group_file"', false);

    $this->actingAs($this->teacher)->get(route('lost-found.index'))->assertDontSee('data-report="lost_found"', false);
    $this->get(route('events.show', $event))->assertDontSee('data-report="event"', false);
    $this->get(route('groups.show', $group))->assertDontSee('data-report="group"', false)->assertDontSee('data-report="group_file"', false);
});

test('administrators see the new kinds of reports, can open a reported file and the reporter is told', function () {
    Storage::fake('local');
    $group = sreGroup($this->teacher, $this->student);
    $file = GroupFile::create(['group_id' => $group->id, 'uploaded_by' => $this->teacher->id, 'name' => 'answers.pdf', 'path' => 'group-files/a.pdf', 'mime_type' => 'application/pdf', 'size' => 10]);
    Storage::disk('local')->put($file->path, 'pdf');
    $event = Event::create(['creator_id' => $this->teacher->id, 'title' => 'Dance', 'description' => 'Bring snacks', 'starts_at' => now()->addDay()]);
    $fileReport = Report::create(['reporter_id' => $this->student->id, 'reportable_type' => GroupFile::class, 'reportable_id' => $file->id, 'reason' => 'Cheating']);
    $eventReport = Report::create(['reporter_id' => $this->student->id, 'reportable_type' => Event::class, 'reportable_id' => $event->id, 'reason' => 'Spam']);

    $this->actingAs($this->admin)->get(route('admin.reports'))
        ->assertOk()
        ->assertSee('Group file')
        ->assertSee('shared a file in Chess Club')
        ->assertSee('answers.pdf')
        ->assertSee(route('groups.files.download', $file), false)
        ->assertSee('Bring snacks')
        ->assertSee(route('events.show', $event), false);

    $this->get(route('groups.files.download', $file))->assertOk();

    Notification::fake();
    $this->patch(route('admin.reports.update', $eventReport), ['status' => 'resolved', 'action' => 'none']);
    $this->patch(route('admin.reports.update', $fileReport), ['status' => 'dismissed', 'action' => 'none']);
    $messages = [];
    Notification::assertSentTo($this->student, ReportOutcomeNotification::class, function ($notification) use (&$messages) {
        $messages[] = $notification->toArray($this->student)['message'];

        return true;
    });
    expect($messages[0])->toStartWith('Thanks for reporting an event.')
        ->and($messages[1])->toStartWith('Thanks for reporting a group file.');
});

// --- Editing comments ---------------------------------------------------------------------

test('authors can edit a comment in its first 15 minutes, and it is marked edited', function () {
    $comment = sreComment($this->student);

    $this->actingAs($this->student)->get(route('posts.show', $comment->post_id))
        ->assertSee('data-edit-comment="'.$comment->id.'"', false);

    $response = $this->patchJson(route('comments.update', $comment), ['body' => 'Great job'])->assertOk();
    expect($comment->fresh())->body->toBe('Great job')->edited_at->not->toBeNull()
        ->and($response->json('html'))->toContain('Great job')->toContain('· edited');

    // Saving the same text again changes nothing.
    $editedAt = $comment->fresh()->edited_at;
    $this->travel(2)->minutes();
    $this->patchJson(route('comments.update', $comment), ['body' => 'Great job'])->assertOk();
    expect($comment->fresh()->edited_at->equalTo($editedAt))->toBeTrue();
});

test('comments cannot be edited after 15 minutes, by someone else, or into blocked words', function () {
    $old = sreComment($this->student, now()->subMinutes(16));
    $this->actingAs($this->student)->get(route('posts.show', $old->post_id))
        ->assertDontSee('data-edit-comment', false);
    $this->patchJson(route('comments.update', $old), ['body' => 'Changed'])
        ->assertForbidden()
        ->assertJson(['message' => 'Comments can only be edited in the first 15 minutes after posting.']);

    $fresh = sreComment($this->student);
    $this->actingAs($this->teacher)->patchJson(route('comments.update', $fresh), ['body' => 'Hacked'])->assertForbidden();

    BannedWord::create(['word' => 'dang', 'severity' => 'block']);
    BannedWord::create(['word' => 'heck', 'severity' => 'warn']);
    $this->actingAs($this->student)->patchJson(route('comments.update', $fresh), ['body' => 'dang it'])->assertUnprocessable();
    expect($fresh->fresh()->body)->toBe('Grat job');

    $this->patchJson(route('comments.update', $fresh), ['body' => 'heck yes'])->assertOk()->assertJson(['warning' => true]);
    expect(ContentFlag::where('flaggable_id', $fresh->id)->where('status', 'open')->count())->toBe(1);
});

// --- Drafts -------------------------------------------------------------------------------

test('post boxes and chat keep drafts, and a saved post clears its draft', function () {
    $group = sreGroup($this->teacher, $this->student);

    $this->actingAs($this->student)->get(route('dashboard'))
        ->assertSee('<meta name="draft-scope" content="'.$this->student->id.'">', false)
        ->assertSee('data-draft="post-home"', false)
        ->assertDontSee('name="cleared-draft"', false);
    $this->get(route('groups.show', $group))->assertSee('data-draft="post-group-'.$group->id.'"', false);

    $this->post(route('posts.store'), ['body' => 'Hello school', 'visibility' => 'public', '_draft' => 'post-home'])
        ->assertRedirect(route('dashboard'));
    $this->get(route('dashboard'))->assertSee('<meta name="cleared-draft" content="post-home">', false);
    $this->get(route('dashboard'))->assertDontSee('name="cleared-draft"', false);

    // Only plain names are passed back to the page.
    $this->post(route('posts.store'), ['body' => 'Again', 'visibility' => 'public', '_draft' => '"><script>x</script>']);
    $this->get(route('dashboard'))->assertSee('<meta name="cleared-draft" content="scriptxscript">', false);
});

// --- Admin numbers and the email limit ----------------------------------------------------

test('the dashboard shows students active this week and posts per day', function () {
    User::factory()->create(['last_active_at' => now()->subDays(2)]);
    User::factory()->create(['last_active_at' => now()->subDays(8)]);
    User::factory()->create(['role' => 'teacher', 'last_active_at' => now()]);
    Post::create(['user_id' => $this->student->id, 'body' => 'Today', 'visibility' => 'public']);

    $html = $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()->getContent();

    expect($html)->toMatch('/data-stat="active_week">.*?data-count="1"/s')
        ->and(preg_match_all('/ posts?<\/title><\/rect>/', $html))->toBe(30)
        ->and($html)->toContain('Posts per day');
});

test('a visit records when someone was last active, at most every 15 minutes', function () {
    $this->actingAs($this->student)->get(route('dashboard'));
    $first = $this->student->fresh()->last_active_at;
    expect($first)->not->toBeNull();

    $this->travel(5)->minutes();
    $this->get(route('dashboard'));
    expect($this->student->fresh()->last_active_at->equalTo($first))->toBeTrue();

    $this->travel(15)->minutes();
    $this->get(route('dashboard'));
    expect($this->student->fresh()->last_active_at->gt($first))->toBeTrue();
});

test('sent emails are counted by kind, and the dashboard warns near the daily limit', function () {
    config(['mail.daily_limit' => 10]);
    $newcomer = User::factory()->unverified()->create();
    $newcomer->notify(new VerifyEmail);
    Mail::raw('Hello', fn ($message) => $message->to('someone@example.com'));

    expect(MailBudget::sentToday())->toBe(2)
        ->and(MailBudget::sentToday('verification'))->toBe(1);

    $this->actingAs($this->admin)->get(route('admin.dashboard'))
        ->assertDontSee('data-mail-warning', false)
        ->assertSee('1 sign-up verification · limit 10 a day');

    DB::table('mail_counts')->where('kind', 'other')->update(['sent' => 7]);
    $this->get(route('admin.dashboard'))
        ->assertSee('data-mail-warning', false)
        ->assertSee('Today&#039;s email limit is almost used up', false)
        ->assertSee('Hallway has sent 8 of the 10 emails');
});

test('once the daily limit is reached, sign-up still works and says the email comes tomorrow', function () {
    config(['mail.daily_limit' => 5]);
    DB::table('mail_counts')->insert(['date' => today()->toDateString(), 'kind' => 'other', 'sent' => 5]);
    Notification::fake();

    $this->post('/register', [
        'name' => 'New Student', 'email' => 'new@example.com',
        'password' => 'correct-horse-battery', 'password_confirmation' => 'correct-horse-battery', 'terms' => '1',
    ])->assertRedirect(route('dashboard'));

    Notification::assertNothingSent();
    expect(session('verification_email'))->toBe('deferred');

    // Students who aren't on the roster wait for approval first, then reach this page.
    $newcomer = User::where('email', 'new@example.com')->first();
    $newcomer->update(['status' => 'approved']);
    $this->actingAs($newcomer)->get(route('verification.notice'))->assertSee('Hallway has sent as many emails as it can today');
    $this->post(route('verification.send'))->assertSessionHas('status', 'verification-deferred');
});

test('if the email service refuses a verification email, Resend says to try again', function () {
    Mail::extend('refusing', fn () => new class extends AbstractTransport
    {
        protected function doSend(SentMessage $message): void
        {
            throw new TransportException('Daily limit reached');
        }

        public function __toString(): string
        {
            return 'refusing://';
        }
    });
    config(['mail.mailers.refusing' => ['transport' => 'refusing'], 'mail.default' => 'refusing']);
    $newcomer = User::factory()->unverified()->create();

    $this->actingAs($newcomer)->post(route('verification.send'))
        ->assertSessionHas('status', 'verification-failed');
    $this->get(route('verification.notice'))->assertSee("We couldn't send the email just now", false);
    expect(MailBudget::sentToday())->toBe(0);
});
