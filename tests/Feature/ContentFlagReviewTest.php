<?php

use App\Models\ActivityLog;
use App\Models\BannedWord;
use App\Models\Comment;
use App\Models\ContentFlag;
use App\Models\Post;
use App\Models\User;
use App\Notifications\ModerationWarningNotification;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    BannedWord::create(['word' => 'heck', 'severity' => 'warn']);
    BannedWord::create(['word' => 'forbidden', 'severity' => 'block']);
    BannedWord::forgetCache();

    $this->student = User::factory()->create(['role' => 'student', 'status' => 'approved']);
    $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
});

test('a post with a warn word is published and queued for review', function () {
    $this->actingAs($this->student)
        ->postJson(route('posts.store'), ['body' => 'What the heck is this', 'visibility' => 'public'])
        ->assertCreated()
        ->assertJson(['warning' => true]);

    $post = Post::firstOrFail();
    $flag = ContentFlag::firstOrFail();

    expect($flag->flaggable->is($post))->toBeTrue()
        ->and($flag->user_id)->toBe($this->student->id)
        ->and($flag->word)->toBe('heck')
        ->and($flag->status)->toBe('open');
});

test('a post with a block word is still rejected and nothing is queued', function () {
    $this->actingAs($this->student)
        ->postJson(route('posts.store'), ['body' => 'This is forbidden text', 'visibility' => 'public'])
        ->assertUnprocessable();

    expect(Post::count())->toBe(0)
        ->and(ContentFlag::count())->toBe(0);
});

test('clean posts are not queued', function () {
    $this->actingAs($this->student)
        ->postJson(route('posts.store'), ['body' => 'Hello everyone', 'visibility' => 'public'])
        ->assertCreated()
        ->assertJson(['warning' => false]);

    expect(ContentFlag::count())->toBe(0);
});

test('editing a post to add a warn word queues it once, even across several edits', function () {
    $post = Post::create(['user_id' => $this->student->id, 'body' => 'Hello', 'visibility' => 'public']);

    foreach (['Oh heck', 'Oh heck, again'] as $body) {
        $this->actingAs($this->student)
            ->patchJson(route('posts.update', $post), ['body' => $body, 'visibility' => 'public'])
            ->assertOk()
            ->assertJson(['warning' => true]);
    }

    expect(ContentFlag::where('status', 'open')->count())->toBe(1);
});

test('a comment with a warn word is saved and queued for review', function () {
    $post = Post::create(['user_id' => $this->admin->id, 'body' => 'Announcement', 'visibility' => 'public']);

    $this->actingAs($this->student)
        ->postJson(route('posts.comments.store', $post), ['body' => 'heck yes'])
        ->assertCreated()
        ->assertJson(['warning' => true]);

    $flag = ContentFlag::firstOrFail();
    expect($flag->flaggable)->toBeInstanceOf(Comment::class)
        ->and($flag->user_id)->toBe($this->student->id);
});

test('admins can see the queue with the flagged word highlighted', function () {
    $post = Post::create(['user_id' => $this->student->id, 'body' => 'What the heck', 'visibility' => 'public']);
    ContentFlag::raise($post, $this->student, 'heck');

    $this->actingAs($this->admin)
        ->get(route('admin.flags'))
        ->assertOk()
        ->assertSee('What the <mark class="rounded bg-amber-200 px-0.5 text-slate-900">heck</mark>', false);
});

test('flagged content is escaped before highlighting', function () {
    $post = Post::create(['user_id' => $this->student->id, 'body' => '<script>alert(1)</script> heck', 'visibility' => 'public']);
    ContentFlag::raise($post, $this->student, 'heck');

    $this->actingAs($this->admin)
        ->get(route('admin.flags'))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;', false);
});

test('keeping flagged content leaves it visible and records the review', function () {
    $post = Post::create(['user_id' => $this->student->id, 'body' => 'heck', 'visibility' => 'public']);
    $flag = ContentFlag::raise($post, $this->student, 'heck');

    $this->actingAs($this->admin)
        ->patch(route('admin.flags.update', $flag), ['decision' => 'keep'])
        ->assertRedirect();

    $flag->refresh();
    expect($flag->status)->toBe('kept')
        ->and($flag->reviewed_by)->toBe($this->admin->id)
        ->and($flag->reviewed_at)->not->toBeNull()
        ->and(Post::find($post->id))->not->toBeNull()
        ->and(ActivityLog::where('action', 'reviewed_flagged_content')->exists())->toBeTrue();
});

test('removing flagged content deletes it and can warn the author', function () {
    Notification::fake();
    $post = Post::create(['user_id' => $this->student->id, 'body' => 'heck', 'visibility' => 'public']);
    $flag = ContentFlag::raise($post, $this->student, 'heck');

    $this->actingAs($this->admin)
        ->patch(route('admin.flags.update', $flag), ['decision' => 'remove', 'warn_author' => '1'])
        ->assertRedirect();

    expect($flag->refresh()->status)->toBe('removed')
        ->and(Post::find($post->id))->toBeNull();
    Notification::assertSentTo($this->student, ModerationWarningNotification::class);
});

test('the author is not warned unless the admin asks', function () {
    Notification::fake();
    $post = Post::create(['user_id' => $this->student->id, 'body' => 'heck', 'visibility' => 'public']);
    $flag = ContentFlag::raise($post, $this->student, 'heck');

    $this->actingAs($this->admin)
        ->patch(route('admin.flags.update', $flag), ['decision' => 'remove']);

    Notification::assertNothingSent();
});

test('a flag whose content was already deleted can still be closed', function () {
    $post = Post::create(['user_id' => $this->student->id, 'body' => 'heck', 'visibility' => 'public']);
    $flag = ContentFlag::raise($post, $this->student, 'heck');
    $post->delete();

    $this->actingAs($this->admin)
        ->get(route('admin.flags'))
        ->assertOk()
        ->assertSee('This content has already been deleted.');

    $this->actingAs($this->admin)
        ->patch(route('admin.flags.update', $flag), ['decision' => 'remove'])
        ->assertRedirect();

    expect($flag->refresh()->status)->toBe('removed');
});

test('a flag cannot be reviewed twice', function () {
    $post = Post::create(['user_id' => $this->student->id, 'body' => 'heck', 'visibility' => 'public']);
    $flag = ContentFlag::raise($post, $this->student, 'heck');
    $flag->update(['status' => 'kept']);

    $this->actingAs($this->admin)
        ->patch(route('admin.flags.update', $flag), ['decision' => 'remove'])
        ->assertStatus(422);

    expect(Post::find($post->id))->not->toBeNull();
});

test('non-admins cannot see or review the queue', function () {
    $teacher = User::factory()->create(['role' => 'teacher', 'status' => 'approved']);
    $post = Post::create(['user_id' => $this->student->id, 'body' => 'heck', 'visibility' => 'public']);
    $flag = ContentFlag::raise($post, $this->student, 'heck');

    foreach ([$this->student, $teacher] as $user) {
        $this->actingAs($user)->get(route('admin.flags'))->assertForbidden();
        $this->actingAs($user)->patch(route('admin.flags.update', $flag), ['decision' => 'remove'])->assertForbidden();
    }

    expect($flag->refresh()->status)->toBe('open');
});

test('the admin dashboard shows how many items are waiting', function () {
    $post = Post::create(['user_id' => $this->student->id, 'body' => 'heck', 'visibility' => 'public']);
    ContentFlag::raise($post, $this->student, 'heck');

    $this->actingAs($this->admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Flagged wording')
        ->assertSee('Review flagged wording (1)');
});
