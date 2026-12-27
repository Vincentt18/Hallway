<?php

use App\Models\Comment;
use App\Models\Conversation;
use App\Models\Event;
use App\Models\Friendship;
use App\Models\Poll;
use App\Models\Post;
use App\Models\SchoolGroup;
use App\Models\User;

beforeEach(function () {
    $this->student = User::factory()->create(['status' => 'approved', 'name' => 'Sam Student']);
    $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
});

function befriend(User $a, User $b): void
{
    Friendship::create(['requester_id' => $a->id, 'addressee_id' => $b->id, 'status' => 'accepted']);
}

/*
 * Empty screens
 */

test('empty pages explain themselves instead of showing nothing', function (string $route, string $message) {
    $this->actingAs($this->student)->get(route($route))->assertOk()->assertSee($message);
})->with([
    'feed' => ['dashboard', 'Your feed is quiet'],
    'feed upcoming box' => ['dashboard', 'No upcoming events'],
    'groups' => ['groups.index', 'No groups yet'],
    'events' => ['events.index', 'No upcoming events'],
    'polls' => ['polls.index', 'No polls yet'],
    'lost and found' => ['lost-found.index', 'Nothing lost or found right now'],
    'notifications' => ['notifications.index', 'all caught up'],
    'messages' => ['messages.index', 'No conversations yet'],
]);

test('the admin dashboard says when there were no sign-ups instead of drawing an empty chart', function () {
    User::query()->update(['created_at' => now()->subDays(60)]);

    $this->actingAs($this->admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('No new sign-ups in the last 30 days')
        ->assertSee('Nothing waiting for review');
});

/*
 * Upcoming events
 */

test('the feed and the events page list upcoming events soonest first and skip past ones', function () {
    Event::create(['creator_id' => $this->admin->id, 'title' => 'Far Fair', 'starts_at' => now()->addDays(20)]);
    Event::create(['creator_id' => $this->admin->id, 'title' => 'Soon Show', 'starts_at' => now()->addDays(2)]);
    Event::create(['creator_id' => $this->admin->id, 'title' => 'Old Opening', 'starts_at' => now()->subDays(3)]);

    $this->actingAs($this->student)->get(route('dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['Soon Show', 'Far Fair'])
        ->assertDontSee('Old Opening')
        ->assertDontSee('No upcoming events');

    $this->actingAs($this->student)->get(route('events.index', ['month' => now()->addDays(40)->format('Y-m')]))
        ->assertOk()
        ->assertSeeInOrder(['Soon Show', 'Far Fair']);
});

/*
 * Post card
 */

test('the post menu offers report only on other people\'s posts and edit and delete only on your own', function () {
    $mine = Post::create(['user_id' => $this->student->id, 'body' => 'My own words', 'visibility' => 'public']);
    $theirs = Post::create(['user_id' => $this->admin->id, 'body' => 'Someone else', 'visibility' => 'public']);

    $html = $this->actingAs($this->student)->get(route('dashboard'))->assertOk()->getContent();

    expect($html)->toContain('aria-label="Post options"')
        ->and($html)->toContain('data-report="post" data-report-id="'.$theirs->id.'"')
        ->and($html)->not->toContain('data-report="post" data-report-id="'.$mine->id.'"')
        ->and($html)->toContain('data-delete-post="'.$mine->id.'"')
        ->and($html)->not->toContain('data-delete-post="'.$theirs->id.'"');
});

test('the like button reports its state and the comment form stays folded until asked for', function () {
    $post = Post::create(['user_id' => $this->admin->id, 'body' => 'Like me', 'visibility' => 'public']);
    $post->likes()->create(['user_id' => $this->student->id]);

    $html = $this->actingAs($this->student)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('aria-pressed="true"', false)
        ->assertSee('id="comment-form-'.$post->id.'" class="mt-3 hidden gap-2"', false)
        ->assertSee('aria-controls="comment-form-'.$post->id.'"', false)
        ->getContent();
    expect(preg_match('/<\/svg>\s*<span data-comment-count="0">Comment<\/span>\s*<\/button>/', $html))->toBe(1);

    Comment::create(['post_id' => $post->id, 'user_id' => $this->admin->id, 'body' => 'First']);

    $this->actingAs($this->student)->get(route('dashboard'))->assertSee('1 comment');
});

test('friends-only posts are marked as such', function () {
    befriend($this->student, $this->admin);
    Post::create(['user_id' => $this->admin->id, 'body' => 'Just us', 'visibility' => 'friends']);

    $this->actingAs($this->student)->get(route('dashboard'))->assertSee('Friends only');
});

/*
 * Starting a chat
 */

test('the message button opens a chat and lands on it', function () {
    $friend = User::factory()->create(['status' => 'approved']);

    $response = $this->actingAs($this->student)->post(route('messages.direct', $friend));

    $conversation = Conversation::firstOrFail();
    $response->assertRedirect(route('messages.show', $conversation));
});

test('a blocked chat request goes back with a message shown as a toast', function () {
    $private = User::factory()->create(['status' => 'approved', 'message_privacy' => 'none']);

    $this->actingAs($this->student)
        ->from(route('profile.show', $private))
        ->post(route('messages.direct', $private))
        ->assertRedirect(route('profile.show', $private))
        ->assertSessionHas('error');

    $this->actingAs($this->student)
        ->withSession(['error' => 'This person is not taking messages.'])
        ->get(route('dashboard'))
        ->assertSee('role="alert"', false)
        ->assertSee('This person is not taking messages.');

    expect(Conversation::count())->toBe(0);
});

test('a JSON chat request that is not allowed is refused', function () {
    $private = User::factory()->create(['status' => 'approved', 'message_privacy' => 'none']);

    $this->actingAs($this->student)->postJson(route('messages.direct', $private))->assertForbidden();
});

test('profiles and the friends list offer a message button only to people who accept messages', function () {
    $open = User::factory()->create(['status' => 'approved']);
    $closed = User::factory()->create(['status' => 'approved', 'message_privacy' => 'none']);
    befriend($this->student, $open);
    befriend($this->student, $closed);

    $this->actingAs($this->student)->get(route('profile.show', $open))
        ->assertSee(route('messages.direct', $open));
    $this->actingAs($this->student)->get(route('profile.show', $closed))
        ->assertDontSee(route('messages.direct', $closed));
    $this->actingAs($this->student)->get(route('profile.show', $this->student))
        ->assertDontSee(route('messages.direct', $this->student));

    $this->actingAs($this->student)->get(route('friends.index'))
        ->assertSee(route('messages.direct', $open))
        ->assertDontSee(route('messages.direct', $closed));
});

test('the messages page lists friends to start a chat with', function () {
    $friend = User::factory()->create(['status' => 'approved', 'name' => 'Fran Friend']);
    $stranger = User::factory()->create(['status' => 'approved', 'name' => 'Stan Stranger']);
    befriend($friend, $this->student);

    $this->actingAs($this->student)->get(route('messages.index'))
        ->assertOk()
        ->assertSee('Fran Friend')
        ->assertSee(route('messages.direct', $friend))
        ->assertDontSee('Stan Stranger');
});

test('who may message whom follows each person\'s privacy setting', function () {
    $friend = User::factory()->create(['status' => 'approved', 'message_privacy' => 'friends']);
    $stranger = User::factory()->create(['status' => 'approved', 'message_privacy' => 'friends']);
    befriend($this->student, $friend);

    expect($friend->canBeMessagedBy($this->student))->toBeTrue()
        ->and($stranger->canBeMessagedBy($this->student))->toBeFalse()
        ->and($this->student->canBeMessagedBy($this->student))->toBeFalse()
        ->and($this->admin->canBeMessagedBy($this->student))->toBeTrue();
});

/*
 * Groups search
 */

test('groups can be searched by name', function () {
    SchoolGroup::create(['owner_id' => $this->admin->id, 'name' => 'Chess Club', 'type' => 'club', 'is_private' => false]);
    SchoolGroup::create(['owner_id' => $this->admin->id, 'name' => 'Robotics Team', 'type' => 'club', 'is_private' => true]);

    $this->actingAs($this->student)->get(route('groups.index', ['q' => 'chess']))
        ->assertOk()
        ->assertSee('Chess Club')
        ->assertDontSee('Robotics Team');

    $this->actingAs($this->student)->get(route('groups.index', ['q' => 'zzz']))
        ->assertSee('No groups match “zzz”', false)
        ->assertDontSee('&amp;ldquo;', false);

    $this->actingAs($this->student)->get(route('groups.index', ['q' => '<b>x</b>']))
        ->assertDontSee('<b>x</b>', false);

    $this->actingAs($this->student)->get(route('groups.index'))
        ->assertSee('Private')
        ->assertSee('Request to join');
});

/*
 * Toast
 */

test('a status message appears once as a toast and is no longer repeated inline', function () {
    $html = $this->actingAs($this->admin)
        ->withSession(['status' => 'Flag dismissed.'])
        ->get(route('admin.flags'))
        ->assertOk()
        ->getContent();

    expect(substr_count($html, 'Flag dismissed.'))->toBe(1)
        ->and($html)->toContain('x-data="toast"');
});

test('polls with several options still render fully and without the empty message', function () {
    $poll = Poll::create(['created_by' => $this->admin->id, 'question' => 'Best lunch?']);
    $poll->options()->createMany([['label' => 'Pizza'], ['label' => 'Pasta'], ['label' => 'Salad']]);

    $html = $this->actingAs($this->student)->get(route('polls.index'))
        ->assertOk()
        ->assertSeeInOrder(['Best lunch?', 'Pizza', 'Pasta', 'Salad'])
        ->assertDontSee('No polls yet')
        ->getContent();

    expect(substr_count($html, '<article'))->toBe(substr_count($html, '</article>'));
});
