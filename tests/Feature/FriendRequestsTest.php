<?php

use App\Models\Friendship;
use App\Models\User;
use App\Notifications\FriendRequestNotification;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->me = User::factory()->create(['status' => 'approved', 'name' => 'Mia Me', 'grade' => 'Grade 10', 'section' => '10-B']);
    $this->other = User::factory()->create(['status' => 'approved', 'name' => 'Oscar Other', 'grade' => 'Grade 12', 'section' => '12-A']);
});

function friendship(User $from, User $to, string $status = 'pending'): Friendship
{
    return Friendship::create(['requester_id' => $from->id, 'addressee_id' => $to->id, 'status' => $status]);
}

/*
 * Where friend requests can be sent from
 */

test('profiles offer a friend button that follows the friendship', function (?string $setup, string $expect) {
    match ($setup) {
        'sent' => friendship($this->me, $this->other),
        'received' => friendship($this->other, $this->me),
        'friends' => friendship($this->me, $this->other, 'accepted'),
        default => null,
    };

    $this->actingAs($this->me)->get(route('profile.show', $this->other))
        ->assertOk()
        ->assertSee('data-friend-button="'.$this->other->id.'"', false)
        ->assertSee($expect, false);
})->with([
    'strangers' => [null, 'data-friend-action="send"'],
    'request sent' => ['sent', 'data-friend-action="cancel"'],
    'request received' => ['received', 'data-friend-action="accept"'],
    'friends' => ['friends', 'data-friend-state="friends"'],
]);

test('your own profile has no friend button', function () {
    $this->actingAs($this->me)->get(route('profile.show', $this->me))
        ->assertDontSee('data-friend-button', false);
});

test('search results let you add people, in any grade', function () {
    $html = $this->actingAs($this->me)->get(route('search', ['q' => 'Oscar']))->assertOk()->getContent();

    expect($html)->toContain('Oscar Other')
        ->and($html)->toContain('data-friend-action="send" data-user="'.$this->other->id.'"')
        ->and($html)->toContain('Grade 12 · 12-A');
});

test('search works out every friend status in one query', function () {
    $people = User::factory()->count(6)->create(['status' => 'approved', 'name' => 'Same Name']);
    friendship($this->me, $people[0]);
    friendship($people[1], $this->me);
    friendship($this->me, $people[2], 'accepted');

    DB::enableQueryLog();
    $this->actingAs($this->me)->get(route('search', ['q' => 'Same Name']))->assertOk();
    $friendshipQueries = collect(DB::getQueryLog())
        ->filter(fn ($q) => str_contains($q['query'], 'from "friendships"') && ! str_contains($q['query'], 'exists'));

    expect($friendshipQueries)->toHaveCount(1);
});

/*
 * Sending, accepting, cancelling
 */

test('sending a request returns the new button and notifies once', function () {
    $response = $this->actingAs($this->me)->postJson(route('friends.send', $this->other))
        ->assertOk()
        ->assertJson(['ok' => true, 'status' => 'requested']);

    expect($response->json('html'))->toContain('Request sent')->toContain('data-friend-action="cancel"');
    expect($this->other->notifications()->where('type', FriendRequestNotification::class)->count())->toBe(1);

    // Clicking again changes nothing and sends no second notification.
    $this->actingAs($this->me)->postJson(route('friends.send', $this->other))->assertOk()->assertJson(['status' => 'requested']);
    expect(Friendship::count())->toBe(1)
        ->and($this->other->notifications()->count())->toBe(1);
});

test('adding someone who already asked you accepts their request', function () {
    friendship($this->other, $this->me);

    $this->actingAs($this->me)->postJson(route('friends.send', $this->other))
        ->assertOk()
        ->assertJson(['status' => 'friends']);

    expect(Friendship::sole()->status)->toBe('accepted');
});

test('accepting and declining return the new button', function () {
    $request = friendship($this->other, $this->me);

    $this->actingAs($this->me)->patchJson(route('friendships.respond', [$request, 'accepted']))
        ->assertOk()
        ->assertJson(['status' => 'friends'])
        ->assertJsonPath('html', fn ($html) => str_contains($html, 'data-friend-state="friends"'));

    $this->actingAs($this->me)->patchJson(route('friendships.respond', [$request, 'declined']))
        ->assertStatus(422);
});

test('cancelling a sent request removes it', function () {
    friendship($this->me, $this->other);

    $this->actingAs($this->me)->deleteJson(route('friends.remove', $this->other))
        ->assertOk()
        ->assertJson(['status' => 'none'])
        ->assertJsonPath('html', fn ($html) => str_contains($html, 'data-friend-action="send"'));

    expect(Friendship::count())->toBe(0);
});

test('a declined request still looks sent to its sender, so nobody is told they were turned down', function () {
    friendship($this->me, $this->other, 'declined');

    $this->actingAs($this->me)->get(route('profile.show', $this->other))->assertSee('Request sent');
    $this->actingAs($this->me)->get(route('friends.index'))->assertSeeInOrder(['Sent requests', 'Oscar Other']);
    $this->actingAs($this->me)->postJson(route('friends.send', $this->other))->assertJson(['status' => 'requested']);

    expect($this->other->notifications()->count())->toBe(0);
});

test('whoever declined can change their mind and send their own request', function () {
    friendship($this->other, $this->me, 'declined');

    $this->actingAs($this->me)->get(route('profile.show', $this->other))->assertSee('data-friend-action="send"', false);
    $this->actingAs($this->me)->postJson(route('friends.send', $this->other))->assertJson(['status' => 'requested']);

    $row = Friendship::sole();
    expect($row->requester_id)->toBe($this->me->id)
        ->and($row->status)->toBe('pending');
});

test('requests to accounts that are not approved are refused', function () {
    $pending = User::factory()->create(['status' => 'pending']);

    $this->actingAs($this->me)->postJson(route('friends.send', $pending))->assertStatus(422);
});

test('the full-width flag is kept when the button is swapped', function () {
    $this->actingAs($this->me)->postJson(route('friends.send', $this->other).'?full=1')
        ->assertJsonPath('html', fn ($html) => str_contains($html, 'data-full="1"'));
});

/*
 * Private profiles
 */

test('a friends-only profile shows a private page with a way to connect, not a dead end', function () {
    $this->other->update(['profile_privacy' => 'friends', 'bio' => 'Secret bio']);

    $this->actingAs($this->me)->get(route('profile.show', $this->other))
        ->assertForbidden()
        ->assertSee('This profile is private')
        ->assertSee('Oscar Other')
        ->assertSee('Send a friend request')
        ->assertSee('data-friend-action="send"', false)
        ->assertSee('data-report="user"', false)
        ->assertDontSee('Secret bio');
});

test('the private page says when a request is already on its way', function () {
    $this->other->update(['profile_privacy' => 'friends']);
    friendship($this->me, $this->other);

    $this->actingAs($this->me)->get(route('profile.show', $this->other))
        ->assertForbidden()
        ->assertSee('Your friend request has been sent');
});

test('friends get the full profile', function () {
    $this->other->update(['profile_privacy' => 'friends', 'bio' => 'Secret bio']);
    friendship($this->me, $this->other, 'accepted');

    $this->actingAs($this->me)->get(route('profile.show', $this->other))
        ->assertOk()
        ->assertSee('Secret bio');
});

test('an only-me profile explains itself', function () {
    $this->other->update(['profile_privacy' => 'only_me']);

    $this->actingAs($this->me)->get(route('profile.show', $this->other))
        ->assertForbidden()
        ->assertSee('keeps their profile to themselves');
});

/*
 * Friends page
 */

test('suggestions give a reason, rank friends in common first and skip only-me profiles', function () {
    $friend = User::factory()->create(['status' => 'approved']);
    friendship($this->me, $friend, 'accepted');
    $friendOfFriend = User::factory()->create(['status' => 'approved', 'name' => 'Fiona Foaf', 'grade' => 'Grade 7', 'section' => '7-C']);
    friendship($friend, $friendOfFriend, 'accepted');
    User::factory()->create(['status' => 'approved', 'name' => 'Cara Classmate', 'grade' => 'Grade 11', 'section' => '10-B']);
    User::factory()->create(['status' => 'approved', 'name' => 'Gabe Grademate', 'grade' => 'Grade 10', 'section' => '10-Z']);
    User::factory()->create(['status' => 'approved', 'name' => 'Hidden Hana', 'section' => '10-B', 'profile_privacy' => 'only_me']);

    $this->actingAs($this->me)->get(route('friends.index'))
        ->assertOk()
        ->assertSeeInOrder(['Fiona Foaf', '1 friend in common', 'Cara Classmate', 'Same section (10-B)', 'Gabe Grademate', 'Same grade (Grade 10)'])
        ->assertDontSee('Hidden Hana');
});

test('people with no grade or section are not all suggested to each other', function () {
    $this->me->update(['grade' => null, 'section' => null]);
    User::factory()->create(['status' => 'approved', 'name' => 'Blank Ben', 'grade' => null, 'section' => null]);

    $this->actingAs($this->me)->get(route('friends.index'))
        ->assertDontSee('Blank Ben')
        ->assertSeeText('Add your grade and section in Settings');
});

test('the friends page lists sent requests with a cancel button and has a people search', function () {
    friendship($this->me, $this->other);

    $this->actingAs($this->me)->get(route('friends.index'))
        ->assertSee('Sent requests')
        ->assertSee('data-friend-action="cancel" data-user="'.$this->other->id.'"', false)
        ->assertSee('action="'.route('search').'"', false);
});

test('privacy settings explain that strangers can still send a request', function () {
    $this->actingAs($this->me)->get(route('profile.edit'))
        ->assertSee('Others can still send you a friend request.');
});
