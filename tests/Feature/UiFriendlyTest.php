<?php

use App\Models\Event;
use App\Models\Friendship;
use App\Models\GroupMember;
use App\Models\Poll;
use App\Models\PollVote;
use App\Models\Post;
use App\Models\SchoolGroup;
use App\Models\User;

beforeEach(function () {
    $this->student = User::factory()->create(['grade' => 'Grade 10', 'section' => 'B']);
    $this->teacher = User::factory()->create(['role' => 'teacher', 'grade' => null, 'section' => null]);
});

function uiBefriend(User $a, User $b): void
{
    Friendship::create(['requester_id' => $a->id, 'addressee_id' => $b->id, 'status' => 'accepted']);
}

function uiGroupWith(User $owner, array $members = [], array $attributes = []): SchoolGroup
{
    $group = SchoolGroup::create(['owner_id' => $owner->id, 'name' => 'Chess Club', 'type' => 'club', ...$attributes]);
    GroupMember::create(['group_id' => $group->id, 'user_id' => $owner->id, 'role' => 'owner', 'status' => 'approved']);
    foreach ($members as $member => $status) {
        GroupMember::create(['group_id' => $group->id, 'user_id' => $member, 'role' => 'member', 'status' => $status]);
    }

    return $group;
}

/** A pattern for a link to $url marked as the current page, whatever the spacing. */
function uiCurrentLink(string $url): string
{
    return '/href="'.preg_quote($url, '/').'"\\s+aria-current="page"/';
}

/*
 * Feed tabs
 */

test('the feed tabs show only that kind of post', function () {
    $friend = User::factory()->create();
    $stranger = User::factory()->create();
    uiBefriend($this->student, $friend);
    $group = uiGroupWith($this->teacher, [$this->student->id => 'approved']);

    Post::create(['user_id' => $friend->id, 'body' => 'Friend post', 'visibility' => 'public']);
    Post::create(['user_id' => $stranger->id, 'body' => 'Stranger post', 'visibility' => 'public']);
    Post::create(['user_id' => $this->teacher->id, 'body' => 'Office announcement', 'visibility' => 'public', 'is_announcement' => true]);
    Post::create(['user_id' => $this->teacher->id, 'body' => 'Pinned rules', 'visibility' => 'public', 'is_announcement' => true, 'is_pinned' => true]);
    Post::create(['user_id' => $stranger->id, 'group_id' => $group->id, 'body' => 'Club meeting', 'visibility' => 'group']);

    $all = $this->actingAs($this->student)->get(route('dashboard'))
        ->assertSee(['Friend post', 'Stranger post', 'Office announcement', 'Pinned rules', 'Club meeting'])
        ->getContent();
    expect($all)->toMatch(uiCurrentLink(route('dashboard')));

    $announcements = $this->actingAs($this->student)->get(route('dashboard', ['show' => 'announcements']))
        ->assertSee('Office announcement')->assertSee('Pinned rules')
        ->assertDontSee('Friend post')->assertDontSee('Club meeting')
        ->getContent();
    expect($announcements)->toMatch(uiCurrentLink(route('dashboard', ['show' => 'announcements'])));

    $this->actingAs($this->student)->get(route('dashboard', ['show' => 'friends']))
        ->assertSee('Friend post')
        ->assertDontSee('Stranger post')->assertDontSee('Office announcement')->assertDontSee('Pinned rules');

    $this->actingAs($this->student)->get(route('dashboard', ['show' => 'groups']))
        ->assertSee('Club meeting')
        ->assertDontSee('Friend post')->assertDontSee('Stranger post');

    // Anything unknown is just the normal feed.
    $this->actingAs($this->student)->get(route('dashboard', ['show' => 'nonsense']))
        ->assertOk()->assertSee('Stranger post');
});

test('the feed tabs still respect who may see a post', function () {
    $outsider = User::factory()->create();
    $friend = User::factory()->create();
    uiBefriend($outsider, $friend);
    Post::create(['user_id' => $friend->id, 'body' => 'Only for my friends', 'visibility' => 'friends']);
    $private = uiGroupWith($this->teacher, [], ['is_private' => true, 'name' => 'Staff room']);
    Post::create(['user_id' => $this->teacher->id, 'group_id' => $private->id, 'body' => 'Staff only', 'visibility' => 'group']);

    foreach (['all', 'friends', 'groups'] as $tab) {
        $this->actingAs($this->student)->get(route('dashboard', ['show' => $tab]))
            ->assertDontSee('Only for my friends')->assertDontSee('Staff only');
    }
});

test('each feed tab explains itself when empty', function () {
    $this->actingAs($this->student)->get(route('dashboard', ['show' => 'announcements']))->assertSee('No announcements yet');
    $this->actingAs($this->student)->get(route('dashboard', ['show' => 'friends']))->assertSee('Nothing from your friends yet');
    $this->actingAs($this->student)->get(route('dashboard', ['show' => 'groups']))->assertSee('joined any groups');
});

test('a post nobody has liked shows no "0"', function () {
    Post::create(['user_id' => $this->teacher->id, 'body' => 'Fresh post', 'visibility' => 'public']);

    $this->actingAs($this->student)->get(route('dashboard'))
        ->assertSee('<span data-like-count class="empty:hidden"></span>', false);
});

/*
 * The column beside the feed
 */

test('the feed side column shows open polls, groups and people you may know', function () {
    $open = Poll::create(['created_by' => $this->teacher->id, 'question' => 'Open question?']);
    $open->options()->createMany([['label' => 'Yes'], ['label' => 'No']]);
    $answered = Poll::create(['created_by' => $this->teacher->id, 'question' => 'Answered question?']);
    $answered->options()->createMany([['label' => 'A'], ['label' => 'B']]);
    PollVote::create(['poll_id' => $answered->id, 'poll_option_id' => $answered->options()->first()->id, 'user_id' => $this->student->id]);
    Poll::create(['created_by' => $this->teacher->id, 'question' => 'Closed question?', 'closes_at' => now()->subDay()]);

    $group = uiGroupWith($this->teacher, [$this->student->id => 'approved'], ['name' => 'Robotics']);
    Post::create(['user_id' => $this->teacher->id, 'group_id' => $group->id, 'body' => 'Build day', 'visibility' => 'group']);

    $classmate = User::factory()->create(['name' => 'Classmate Cara', 'grade' => 'Grade 10', 'section' => 'B']);
    $hidden = User::factory()->create(['name' => 'Hidden Hal', 'grade' => 'Grade 10', 'section' => 'B', 'profile_privacy' => 'only_me']);
    $friend = User::factory()->create(['name' => 'Friend Fay', 'grade' => 'Grade 10', 'section' => 'B']);
    uiBefriend($this->student, $friend);

    $this->actingAs($this->student)->get(route('dashboard'))
        ->assertSee('Open polls')->assertSee('Open question?')->assertSee('data-poll="'.$open->id.'"', false)
        ->assertDontSee('Answered question?')->assertDontSee('Closed question?')
        ->assertSee('Your groups')->assertSee('Robotics')->assertSee('1 new post this week')
        ->assertSee('People you may know')->assertSee('Classmate Cara')->assertSee('Same section (B)')
        ->assertDontSee('Hidden Hal');

    // Someone already a friend isn't suggested; Fay only appears if she is in the feed.
    $html = $this->actingAs($this->student)->get(route('dashboard'))->getContent();
    $people = substr($html, strpos($html, 'People you may know'));
    expect($people)->not->toContain('Friend Fay');
});

test('the upcoming box shows the last event when nothing is planned', function () {
    Event::create(['creator_id' => $this->teacher->id, 'title' => 'Foundation Day', 'starts_at' => now()->subDays(3)]);

    $this->actingAs($this->student)->get(route('dashboard'))
        ->assertSee('No upcoming events yet.')->assertSee('Last event')->assertSee('Foundation Day');
    $this->actingAs($this->student)->get(route('events.index'))
        ->assertSee('No upcoming events')->assertSee('Last event · ', false)->assertSee('Foundation Day');
});

/*
 * Groups
 */

test('the groups page lists my groups first and the rest under Discover', function () {
    $mine = uiGroupWith($this->teacher, [$this->student->id => 'approved'], ['name' => 'Robotics']);
    $requested = uiGroupWith($this->teacher, [$this->student->id => 'pending'], ['name' => 'Debate', 'is_private' => true]);
    $other = uiGroupWith($this->teacher, [], ['name' => 'Choir']);

    $html = $this->actingAs($this->student)->get(route('groups.index'))->assertOk()->getContent();
    $myPart = substr($html, strpos($html, 'My groups'), strpos($html, 'Discover') - strpos($html, 'My groups'));
    $discover = substr($html, strpos($html, 'Discover'));

    expect($myPart)->toContain('Robotics')->not->toContain('Choir')
        ->and($discover)->toContain('Choir')->toContain('Debate')->not->toContain('Robotics')
        ->and($discover)->toContain('Request sent')
        ->and($discover)->toContain('data-group-join="'.$other->id.'"')
        ->and($discover)->not->toContain('data-group-join="'.$requested->id.'"');

    // Searching looks through every group, joined or not.
    $this->actingAs($this->student)->get(route('groups.index', ['q' => 'rob']))
        ->assertSee('Results for')->assertSee('Robotics')->assertDontSee('Choir')->assertDontSee('My groups');
});

test('group cards count only approved members', function () {
    $other = User::factory()->create();
    uiGroupWith($this->teacher, [$this->student->id => 'approved', $other->id => 'pending'], ['name' => 'Robotics']);

    $this->actingAs($this->student)->get(route('groups.index'))->assertSee('2 members')->assertDontSee('3 members');
});

/*
 * Events list view
 */

test('events can be shown as a list of what is coming up', function () {
    Event::create(['creator_id' => $this->teacher->id, 'title' => 'Science fair', 'starts_at' => now()->addDays(10)]);
    Event::create(['creator_id' => $this->teacher->id, 'title' => 'Far away trip', 'starts_at' => now()->addMonths(3)]);
    Event::create(['creator_id' => $this->teacher->id, 'title' => 'Old assembly', 'starts_at' => now()->subWeek()]);

    $list = $this->actingAs($this->student)->get(route('events.index', ['view' => 'list']))
        ->assertOk()
        ->assertSeeInOrder(['Science fair', 'Far away trip', 'Recently', 'Old assembly'])
        ->assertSee(now()->addMonths(3)->format('F Y'))
        ->assertDontSee('data-month-grid', false)
        ->getContent();
    expect($list)->toMatch(uiCurrentLink(route('events.index', ['view' => 'list'])));

    $this->actingAs($this->student)->get(route('events.index'))
        ->assertSee('data-month-grid', false)->assertDontSee('Recently');
});

/*
 * One frame for every page
 */

test('pages use one of two widths and the same header', function (string $route, string $width, string $title) {
    $html = $this->actingAs($this->student)->get(route($route))->assertOk()->getContent();

    expect($html)->toContain($width === 'max-w-3xl' ? '<div class="w-full max-w-3xl">' : '<div class="w-full mx-auto max-w-5xl">')
        ->and($html)->toContain('<h1 class="text-2xl font-bold">'.$title.'</h1>');
    foreach (['max-w-xl', 'max-w-2xl', 'max-w-4xl', 'max-w-6xl'] as $odd) {
        expect($html)->not->toContain('mx-auto '.$odd);
    }
})->with([
    ['groups.index', 'max-w-5xl', 'Groups'],
    ['events.index', 'max-w-5xl', 'Events'],
    ['lost-found.index', 'max-w-5xl', 'Lost &amp; Found'],
    ['messages.index', 'max-w-5xl', 'Messages'],
    ['friends.index', 'max-w-5xl', 'Friends'],
    ['profile.edit', 'max-w-5xl', 'Settings'],
    ['search', 'max-w-5xl', 'Search'],
    ['notifications.index', 'max-w-3xl', 'Notifications'],
    ['polls.index', 'max-w-3xl', 'Polls'],
    ['suggestions.index', 'max-w-3xl', 'Suggestion box'],
]);

test('detail and form pages have a way back', function () {
    $event = Event::create(['creator_id' => $this->teacher->id, 'title' => 'Fair', 'starts_at' => now()->addDay()]);
    $group = uiGroupWith($this->teacher, [$this->student->id => 'approved']);

    $back = fn (string $url, bool $history = false) => '/<a href="'.preg_quote($url, '/').'"\\s+'.($history ? 'data-back\\s+' : '').'data-back-link/';

    expect($this->actingAs($this->student)->get(route('events.show', $event))->getContent())->toMatch($back(route('events.index')))
        ->and($this->actingAs($this->student)->get(route('groups.show', $group))->getContent())->toMatch($back(route('groups.index')))
        ->and($this->actingAs($this->student)->get(route('profile.show', $this->teacher))->getContent())->toMatch($back(route('dashboard'), true))
        ->and($this->actingAs($this->teacher)->get(route('events.create'))->getContent())->toMatch($back(route('events.index')));
});

test('the desktop sidebar sticks where it already sits, so it does not shift between pages', function () {
    $this->actingAs($this->student)->get(route('groups.index'))
        ->assertSee('<nav class="sticky top-16', false)
        ->assertDontSee('<nav class="sticky top-20', false);
});
