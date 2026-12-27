<?php

use App\Models\Comment;
use App\Models\Conversation;
use App\Models\Friendship;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ReportOutcomeNotification;

beforeEach(function () {
    $this->me = User::factory()->create(['name' => 'Me Mia', 'grade' => 'Grade 9', 'section' => 'A']);
    $this->bully = User::factory()->create(['name' => 'Bully Bo', 'grade' => 'Grade 9', 'section' => 'A']);
    $this->teacher = User::factory()->create(['role' => 'teacher', 'name' => 'Teacher Tam']);
    $this->admin = User::factory()->create(['role' => 'admin']);
});

function blkBlock(User $blocker, User $blocked)
{
    return test()->actingAs($blocker)->post(route('users.block', $blocked));
}

test('blocking ends any friendship and hides the two from each other in suggestions and search', function () {
    Friendship::create(['requester_id' => $this->me->id, 'addressee_id' => $this->bully->id, 'status' => 'accepted']);

    blkBlock($this->me, $this->bully)->assertRedirect(route('dashboard'))
        ->assertSessionHas('status', "You blocked Bully Bo. They won't be told, and you can unblock them in Settings.");

    expect(Friendship::count())->toBe(0)->and($this->me->hasBlocked($this->bully))->toBeTrue();
    // (The "You blocked…" message still shows on the next page, so look for links to them instead.)
    $this->actingAs($this->me)->get(route('friends.index'))->assertDontSee(route('profile.show', $this->bully), false);
    $this->actingAs($this->me)->get(route('search', ['q' => 'Bully']))->assertDontSee('Bully Bo');
    // Both ways: the blocked person can't find the blocker either.
    $this->actingAs($this->bully)->get(route('search', ['q' => 'Mia']))->assertDontSee('Me Mia');
});

test('posts and comments disappear both ways', function () {
    $myPost = Post::create(['user_id' => $this->me->id, 'body' => 'My public post', 'visibility' => 'public']);
    $theirPost = Post::create(['user_id' => $this->bully->id, 'body' => 'Bully public post', 'visibility' => 'public']);
    $other = User::factory()->create();
    $thirdPost = Post::create(['user_id' => $other->id, 'body' => 'Someone else', 'visibility' => 'public']);
    Comment::create(['post_id' => $thirdPost->id, 'user_id' => $this->bully->id, 'body' => 'Bully comment']);
    blkBlock($this->me, $this->bully);

    $this->actingAs($this->me)->get(route('dashboard'))
        ->assertSee('My public post')->assertSee('Someone else')
        ->assertDontSee('Bully public post')->assertDontSee('Bully comment');
    $this->actingAs($this->bully)->get(route('dashboard'))->assertDontSee('My public post');
    $this->actingAs($this->bully)->get(route('posts.show', $myPost))->assertNotFound();
    $this->actingAs($this->bully)->postJson(route('posts.comments.store', $myPost), ['body' => 'hi'])->assertForbidden();
});

test('blocked people cannot message each other or send friend requests', function () {
    $chat = Conversation::create(['type' => 'direct']);
    $chat->users()->attach([$this->me->id, $this->bully->id]);
    blkBlock($this->me, $this->bully);

    $this->actingAs($this->bully)->postJson(route('messages.store', $chat), ['body' => 'hey'])->assertStatus(422);
    $this->actingAs($this->bully)->post(route('messages.direct', $this->me))->assertSessionHas('error');
    $this->actingAs($this->bully)->postJson(route('friends.send', $this->me))->assertStatus(422);
    expect($chat->messages()->count())->toBe(0);

    $this->actingAs($this->me)->get(route('messages.show', $chat))
        ->assertSeeText("You blocked Bully Bo, so you can't message each other.", false)->assertDontSee('data-chat-form', false);
    $this->actingAs($this->bully)->get(route('messages.show', $chat))
        ->assertSeeText("You can't reply to this conversation.", false)->assertDontSee('data-chat-form', false);
});

test('profiles: the blocker can unblock, the blocked person sees nothing', function () {
    blkBlock($this->me, $this->bully);

    $this->actingAs($this->me)->get(route('profile.show', $this->bully))->assertOk()
        ->assertSee('You blocked Bully Bo')->assertSee(route('users.unblock', $this->bully), false);
    $this->actingAs($this->bully)->get(route('profile.show', $this->me))->assertNotFound()
        ->assertSeeText("This profile isn't available", false)->assertDontSee('Me Mia');
});

test('unblocking from Settings restores everything except the old friendship', function () {
    Post::create(['user_id' => $this->bully->id, 'body' => 'Bully public post', 'visibility' => 'public']);
    blkBlock($this->me, $this->bully);

    $this->actingAs($this->me)->get(route('profile.edit'))->assertSee('Blocked people')->assertSee('Bully Bo');
    $this->delete(route('users.unblock', $this->bully))->assertSessionHas('status', 'You unblocked Bully Bo.');

    $this->get(route('dashboard'))->assertSee('Bully public post');
    $this->get(route('profile.edit'))->assertSee("You haven't blocked anyone.", false);
});

test('teachers, administrators and yourself cannot be blocked, and get no Block button', function () {
    blkBlock($this->me, $this->teacher)->assertSessionHas('error');
    blkBlock($this->me, $this->admin)->assertSessionHas('error');
    blkBlock($this->me, $this->me)->assertSessionHas('error', "You can't block yourself.");
    expect($this->me->blockedUsers()->count())->toBe(0);

    $this->actingAs($this->me)->get(route('profile.show', $this->teacher))->assertDontSee(route('users.block', $this->teacher), false);
    $this->actingAs($this->me)->get(route('profile.show', $this->bully))->assertSee(route('users.block', $this->bully), false);
});

test('the reporter is told when their report is reviewed, without details', function (string $status, string $text) {
    $post = Post::create(['user_id' => $this->bully->id, 'body' => 'Mean', 'visibility' => 'public']);
    $report = Report::create(['reporter_id' => $this->me->id, 'reportable_type' => Post::class, 'reportable_id' => $post->id, 'reason' => 'Bullying or harassment']);

    $this->actingAs($this->admin)->patch(route('admin.reports.update', $report), ['status' => $status, 'action' => 'none'])->assertSessionHasNoErrors();

    $notification = $this->me->notifications()->first();
    expect($notification->type)->toBe(ReportOutcomeNotification::class)
        ->and($notification->data['message'])->toContain($text)->not->toContain('Bully Bo');

    // Reviewing it again doesn't notify twice.
    $this->patch(route('admin.reports.update', $report), ['status' => $status, 'action' => 'none']);
    expect($this->me->notifications()->count())->toBe(1);
})->with([
    'acted on' => ['resolved', 'took action'],
    'dismissed' => ['dismissed', "doesn't break the school rules"],
]);
