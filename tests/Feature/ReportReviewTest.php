<?php

use App\Models\Comment;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ModerationWarningNotification;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
    $this->reporter = User::factory()->create(['status' => 'approved']);
    $this->sender = User::factory()->create(['status' => 'approved']);

    $conversation = Conversation::create(['type' => 'direct']);
    $conversation->users()->attach([$this->reporter->id, $this->sender->id]);
    $this->message = Message::create([
        'conversation_id' => $conversation->id,
        'sender_id' => $this->sender->id,
        'body' => 'You are such a loser',
    ]);
    $this->report = fn (object $content) => Report::create([
        'reporter_id' => $this->reporter->id,
        'reportable_type' => $content::class,
        'reportable_id' => $content->id,
        'reason' => 'Harassment',
    ]);
});

test('warning on a message report reaches the sender', function () {
    Notification::fake();
    $report = ($this->report)($this->message);

    $this->actingAs($this->admin)
        ->patch(route('admin.reports.update', $report), ['status' => 'resolved', 'action' => 'warn'])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($this->sender, ModerationWarningNotification::class);
    expect($report->refresh()->status)->toBe('resolved');
});

test('suspending and banning on a message report apply to the sender', function (string $action, string $expected) {
    $report = ($this->report)($this->message);

    $this->actingAs($this->admin)
        ->patch(route('admin.reports.update', $report), ['status' => 'resolved', 'action' => $action]);

    expect($this->sender->refresh()->status)->toBe($expected);
})->with([
    'suspend' => ['suspend', 'suspended'],
    'ban' => ['ban', 'banned'],
]);

test('acting on a report whose author is gone is refused with a message, not silently ignored', function () {
    $report = ($this->report)($this->message);
    $this->sender->forceDelete();
    // The message is removed with its sender by the foreign key, so nobody can be acted on.

    $this->actingAs($this->admin)
        ->from(route('admin.reports'))
        ->patch(route('admin.reports.update', $report), ['status' => 'resolved', 'action' => 'ban'])
        ->assertRedirect(route('admin.reports'))
        ->assertSessionHasErrors('action');

    expect($report->refresh()->status)->toBe('open');
});

test('deleting a reported message removes it', function () {
    $report = ($this->report)($this->message);

    $this->actingAs($this->admin)
        ->patch(route('admin.reports.update', $report), ['status' => 'resolved', 'action' => 'delete_content']);

    expect(Message::find($this->message->id))->toBeNull();
});

test('a reported post deleted by its author can still be seen and its author warned', function () {
    Notification::fake();
    $author = User::factory()->create(['status' => 'approved']);
    $post = Post::create(['user_id' => $author->id, 'body' => 'Mean post', 'visibility' => 'public']);
    $report = ($this->report)($post);
    $post->delete();

    $this->actingAs($this->admin)
        ->get(route('admin.reports'))
        ->assertOk()
        ->assertSee('Mean post')
        ->assertSee('Deleted');

    $this->actingAs($this->admin)
        ->patch(route('admin.reports.update', $report), ['status' => 'resolved', 'action' => 'warn'])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($author, ModerationWarningNotification::class);
});

test('the reports page shows what was reported for every type', function () {
    $author = User::factory()->create(['status' => 'approved', 'name' => 'Pat Author']);
    $post = Post::create(['user_id' => $author->id, 'body' => 'Reported post text', 'visibility' => 'public']);
    $comment = Comment::create(['post_id' => $post->id, 'user_id' => $this->sender->id, 'body' => 'Reported comment text']);
    $reportedUser = User::factory()->create(['status' => 'approved', 'name' => 'Reported Person']);
    foreach ([$post, $comment, $this->message, $reportedUser] as $content) {
        ($this->report)($content);
    }

    $this->actingAs($this->admin)
        ->get(route('admin.reports'))
        ->assertOk()
        ->assertSee('Reported post text')
        ->assertSee('Reported comment text')
        ->assertSee('comment on Pat Author’s post', false)
        ->assertSee('You are such a loser')
        ->assertSee('private message')
        ->assertSee('Reported Person')
        ->assertSee('Delete account');
});

test('reported text is escaped', function () {
    $post = Post::create(['user_id' => $this->sender->id, 'body' => '<script>alert(1)</script>', 'visibility' => 'public']);
    ($this->report)($post);

    $this->actingAs($this->admin)
        ->get(route('admin.reports'))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;', false);
});
