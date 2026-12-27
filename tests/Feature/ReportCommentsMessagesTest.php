<?php

use App\Models\Comment;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;

beforeEach(function () {
    $this->me = User::factory()->create(['name' => 'Me Mia']);
    $this->bully = User::factory()->create(['name' => 'Bully Bo']);
    $this->outsider = User::factory()->create(['name' => 'Outsider Oz']);
    $this->post = Post::create(['user_id' => $this->me->id, 'body' => 'My post', 'visibility' => 'public']);
    $this->comment = Comment::create(['post_id' => $this->post->id, 'user_id' => $this->bully->id, 'body' => 'Mean comment']);
    $this->chat = Conversation::create(['type' => 'direct']);
    $this->chat->users()->attach([$this->me->id, $this->bully->id]);
    $this->message = $this->chat->messages()->create(['sender_id' => $this->bully->id, 'body' => 'Mean message']);
});

function rcmReport(string $type, int $id, string $reason = 'Bullying or harassment')
{
    return test()->postJson(route('reports.store'), ['type' => $type, 'id' => $id, 'reason' => $reason, 'details' => 'It keeps happening']);
}

test('comments by other people have a Report button, your own do not', function () {
    $mine = Comment::create(['post_id' => $this->post->id, 'user_id' => $this->me->id, 'body' => 'My reply']);

    $this->actingAs($this->me)->get(route('posts.show', $this->post))->assertOk()
        ->assertSee('data-report="comment" data-report-id="'.$this->comment->id.'"', false)
        ->assertSee('aria-label="Report comment by Bully Bo"', false)
        ->assertDontSee('data-report="comment" data-report-id="'.$mine->id.'"', false);
});

test('chat messages from others have a Report button, your own do not', function () {
    $mine = $this->chat->messages()->create(['sender_id' => $this->me->id, 'body' => 'Please stop']);

    $this->actingAs($this->me)->get(route('messages.show', $this->chat))->assertOk()
        ->assertSee('data-report="message" data-report-id="'.$this->message->id.'"', false)
        ->assertSee('aria-label="Report message from Bully Bo"', false)
        ->assertDontSee('data-report="message" data-report-id="'.$mine->id.'"', false);
});

test('a comment and a message can be reported and reach the admin queue', function () {
    $this->actingAs($this->me);
    rcmReport('comment', $this->comment->id)->assertOk()->assertJson(['message' => 'Thanks. Your report was sent to the school administrators.']);
    rcmReport('message', $this->message->id)->assertOk();

    expect(Report::where('reportable_type', Comment::class)->where('reportable_id', $this->comment->id)->first())
        ->reason->toBe('Bullying or harassment')->details->toBe('It keeps happening')->status->toBe('open')
        ->and(Report::where('reportable_type', Message::class)->where('reportable_id', $this->message->id)->exists())->toBeTrue();

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('admin.reports'))->assertOk()->assertSee('Mean comment')->assertSee('Mean message');
});

test('reporting the same thing twice while it is open adds one report', function () {
    $this->actingAs($this->me);
    rcmReport('comment', $this->comment->id)->assertOk();
    rcmReport('comment', $this->comment->id)->assertOk()->assertJson(['message' => 'You already reported this. An administrator will look at it soon.']);

    expect(Report::where('reportable_id', $this->comment->id)->count())->toBe(1);
});

test('nobody can report a chat they are not in, or their own content', function () {
    $this->actingAs($this->outsider);
    rcmReport('message', $this->message->id)->assertStatus(422);

    $this->actingAs($this->bully);
    rcmReport('message', $this->message->id)->assertStatus(422)->assertJson(['message' => "You can't report your own content."]);
    rcmReport('comment', $this->comment->id)->assertStatus(422);
    rcmReport('user', $this->bully->id)->assertStatus(422);

    expect(Report::count())->toBe(0);
});

test('comments on posts you cannot see cannot be reported', function () {
    $hidden = Post::create(['user_id' => $this->me->id, 'body' => 'Friends only', 'visibility' => 'friends']);
    $comment = Comment::create(['post_id' => $hidden->id, 'user_id' => $this->bully->id, 'body' => 'x']);

    $this->actingAs($this->outsider);
    rcmReport('comment', $comment->id)->assertStatus(422);
    rcmReport('post', $hidden->id)->assertStatus(422);
});
