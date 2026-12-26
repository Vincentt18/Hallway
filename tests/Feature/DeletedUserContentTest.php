<?php

use App\Models\Comment;
use App\Models\ContentFlag;
use App\Models\Conversation;
use App\Models\Friendship;
use App\Models\Message;
use App\Models\Post;
use App\Models\Report;
use App\Models\SchoolGroup;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

/*
 * When an admin deletes an account, everything that person wrote stays up, credited to
 * "Deleted user", and no page that shows it may break.
 */
beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
    $this->viewer = User::factory()->create(['status' => 'approved']);
    $this->teacher = User::factory()->create(['role' => 'teacher', 'status' => 'approved']);
    $this->leaver = User::factory()->create(['status' => 'approved', 'name' => 'Lea Leaver']);

    $this->group = SchoolGroup::create(['owner_id' => $this->leaver->id, 'name' => 'Chess Club', 'type' => 'club', 'is_private' => false]);
    $this->leaverPost = Post::create(['user_id' => $this->leaver->id, 'body' => 'LEAVER-FEED-POST', 'visibility' => 'public']);
    Post::create(['user_id' => $this->leaver->id, 'group_id' => $this->group->id, 'body' => 'LEAVER-GROUP-POST', 'visibility' => 'public']);

    $this->viewerPost = Post::create(['user_id' => $this->viewer->id, 'body' => 'VIEWER-POST', 'visibility' => 'public']);
    $comment = Comment::create(['post_id' => $this->viewerPost->id, 'user_id' => $this->leaver->id, 'body' => 'LEAVER-COMMENT']);
    Comment::create(['post_id' => $this->viewerPost->id, 'user_id' => $this->leaver->id, 'parent_id' => $comment->id, 'body' => 'LEAVER-REPLY']);

    $this->conversation = Conversation::create(['type' => 'direct']);
    $this->conversation->users()->attach([$this->viewer->id, $this->leaver->id]);
    Message::create(['conversation_id' => $this->conversation->id, 'sender_id' => $this->leaver->id, 'body' => 'LEAVER-MESSAGE']);

    Friendship::create(['requester_id' => $this->leaver->id, 'addressee_id' => $this->viewer->id, 'status' => 'accepted']);
    Friendship::create(['requester_id' => $this->leaver->id, 'addressee_id' => $this->teacher->id, 'status' => 'pending']);

    Report::create([
        'reporter_id' => $this->leaver->id,
        'reportable_type' => Post::class,
        'reportable_id' => $this->viewerPost->id,
        'reason' => 'Spam',
    ]);
    $this->flag = ContentFlag::raise($comment, $this->leaver, 'darn');

    $this->actingAs($this->admin)->delete(route('admin.users.delete', $this->leaver))->assertRedirect();
    expect($this->leaver->refresh()->trashed())->toBeTrue();
});

test('pages showing a deleted user\'s content still load and credit "Deleted user"', function (string $who, string $route, array $params, string $expect) {
    $user = match ($who) {
        'admin' => $this->admin,
        'teacher' => $this->teacher,
        default => $this->viewer,
    };
    $params = array_map(fn ($param) => match ($param) {
        'group' => $this->group,
        'conversation' => $this->conversation,
        default => $param,
    }, $params);

    $this->actingAs($user)->get(route($route, $params))
        ->assertOk()
        ->assertSee('Deleted user')
        ->assertSee($expect)
        ->assertDontSee('Lea Leaver');
})->with([
    'feed' => ['viewer', 'dashboard', [], 'LEAVER-REPLY'],
    'group page' => ['viewer', 'groups.show', ['group'], 'LEAVER-GROUP-POST'],
    'conversation list' => ['viewer', 'messages.index', [], 'LEAVER-MESSAGE'],
    'conversation' => ['viewer', 'messages.show', ['conversation'], 'LEAVER-MESSAGE'],
    'admin dashboard' => ['admin', 'admin.dashboard', [], 'Spam'],
    'admin posts' => ['admin', 'admin.posts', [], 'LEAVER-FEED-POST'],
    'admin reports' => ['admin', 'admin.reports', [], 'VIEWER-POST'],
    'admin flags' => ['admin', 'admin.flags', [], 'LEAVER-COMMENT'],
]);

test('the chat and comment endpoints return the deleted user\'s content', function () {
    $this->actingAs($this->viewer)->getJson(route('messages.fetch', $this->conversation))
        ->assertOk()
        ->assertJsonFragment(['body' => 'LEAVER-MESSAGE', 'sender' => 'Deleted user']);

    $html = $this->actingAs($this->viewer)->getJson(route('posts.comments.index', $this->viewerPost))
        ->assertOk()
        ->json('html');
    expect($html)->toContain('LEAVER-REPLY')->toContain('Deleted user')->not->toContain('Lea Leaver');
});

test('a direct chat with a deleted user is closed to new messages', function () {
    $this->actingAs($this->viewer)->get(route('messages.show', $this->conversation))
        ->assertSee('This account has been deleted')
        ->assertDontSee('Write a message...');

    $this->actingAs($this->viewer)->postJson(route('messages.store', $this->conversation), ['body' => 'hello?'])
        ->assertStatus(422);
    expect($this->conversation->messages()->count())->toBe(1);
});

test('friend pages hide the deleted user\'s pending request and friendship', function () {
    $this->actingAs($this->teacher)->get(route('friends.index'))->assertOk()->assertDontSee('Deleted user');
    $this->actingAs($this->viewer)->get(route('friends.index'))->assertOk()->assertDontSee('Lea Leaver');
});

test('liking and commenting on a deleted user\'s post works and notifies nobody', function () {
    Notification::fake();

    $this->actingAs($this->viewer)->postJson(route('posts.like', $this->leaverPost))->assertOk();
    $this->actingAs($this->viewer)->postJson(route('posts.comments.store', $this->leaverPost), ['body' => 'Miss you'])->assertSuccessful();

    Notification::assertNothingSent();
});

test('reviewing a flag on a deleted user\'s comment with a warning does not break', function () {
    $this->actingAs($this->admin)
        ->patch(route('admin.flags.update', $this->flag), ['decision' => 'remove', 'warn_author' => true])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($this->flag->refresh()->status)->toBe('removed');
});
