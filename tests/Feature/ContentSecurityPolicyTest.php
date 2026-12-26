<?php

use App\Models\Conversation;
use App\Models\Event;
use App\Models\Message;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\Post;
use App\Models\SchoolGroup;
use App\Models\User;

/*
 * The Content-Security-Policy only allows scripts carrying the page's nonce. These tests
 * check the header and that the pages themselves still work under it: no inline event
 * handlers, no inline style attributes and no Alpine code written in attributes.
 */

function cspNonce(string $header): string
{
    expect($header)->toMatch("/script-src 'self' 'nonce-[A-Za-z0-9+\\/=]+'/");
    preg_match("/'nonce-([^']+)'/", $header, $match);

    return $match[1];
}

function expectPageWorksUnderCsp(string $html, string $nonce, string $page): void
{
    preg_match_all('/<script\b[^>]*>/i', $html, $scripts);
    foreach ($scripts[0] as $tag) {
        expect(str_contains($tag, "nonce=\"{$nonce}\""))->toBeTrue("{$page}: script without the nonce: {$tag}");
    }

    expect($html)
        ->not->toMatch('/\son[a-z]+\s*=\s*["\']/i', "{$page}: has an inline event handler")
        ->not->toMatch('/\sstyle\s*=\s*["\']/i', "{$page}: has an inline style attribute");

    // The CSP build of Alpine only accepts names of registered components and methods.
    preg_match_all('/\s(?:x-data|x-init|x-show|x-on:[\w.:-]+|@[\w.:-]+)="([^"]*)"/', $html, $alpine);
    foreach ($alpine[1] as $expression) {
        expect($expression)->toMatch('/^[A-Za-z_]*$/', "{$page}: Alpine expression needs eval: {$expression}");
    }
}

test('pages send a CSP whose nonce is on every script tag', function () {
    $response = $this->get('/login')->assertOk();
    $header = $response->headers->get('Content-Security-Policy');
    $nonce = cspNonce($header);

    expect($header)
        ->toContain("object-src 'none'")
        ->toContain("frame-ancestors 'none'")
        ->toContain("base-uri 'self'")
        ->toContain("form-action 'self'")
        ->not->toContain('unsafe-inline')
        ->not->toContain('unsafe-eval');
    expect($response->getContent())->toContain("nonce=\"{$nonce}\"");
});

test('each response gets a new nonce', function () {
    $first = cspNonce($this->get('/login')->headers->get('Content-Security-Policy'));
    $second = cspNonce($this->get('/login')->headers->get('Content-Security-Policy'));

    expect($first)->not->toBe($second);
});

test('guest pages work under the CSP', function (string $url) {
    $response = $this->get($url)->assertOk();

    expectPageWorksUnderCsp($response->getContent(), cspNonce($response->headers->get('Content-Security-Policy')), $url);
})->with(['/', '/login', '/register', '/forgot-password', '/terms']);

test('signed-in pages work under the CSP', function (string $role, string $route, array $params = []) {
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
    $student = User::factory()->create(['status' => 'approved']);
    $user = $role === 'admin' ? $admin : $student;

    $group = SchoolGroup::create(['owner_id' => $student->id, 'name' => 'Club', 'type' => 'club', 'is_private' => false]);
    $group->members()->attach($student->id, ['role' => 'owner', 'status' => 'approved']);
    Post::create(['user_id' => $student->id, 'body' => 'Hello', 'visibility' => 'public']);
    $conversation = Conversation::create(['type' => 'direct']);
    $conversation->users()->attach([$student->id, $admin->id]);
    Message::create(['conversation_id' => $conversation->id, 'sender_id' => $admin->id, 'body' => 'Hi']);
    $poll = Poll::create(['created_by' => $admin->id, 'question' => 'Lunch?']);
    $option = PollOption::create(['poll_id' => $poll->id, 'label' => 'Pizza']);
    $poll->votes()->create(['user_id' => $admin->id, 'poll_option_id' => $option->id]);
    $event = Event::create(['creator_id' => $admin->id, 'title' => 'Fair', 'location' => 'Gym', 'starts_at' => now()->addDay()]);

    $params = array_map(fn ($param) => match ($param) {
        'group' => $group,
        'conversation' => $conversation,
        'event' => $event,
        'self' => $student,
        default => $param,
    }, $params);

    $response = $this->actingAs($user)->get(route($route, $params))->assertOk();

    expectPageWorksUnderCsp($response->getContent(), cspNonce($response->headers->get('Content-Security-Policy')), $route);
})->with([
    ['student', 'dashboard'],
    ['student', 'profile.edit'],
    ['student', 'profile.show', ['self']],
    ['student', 'friends.index'],
    ['student', 'notifications.index'],
    ['student', 'search'],
    ['student', 'messages.index'],
    ['student', 'messages.show', ['conversation']],
    ['student', 'groups.index'],
    ['student', 'groups.show', ['group']],
    ['student', 'events.index'],
    ['student', 'events.show', ['event']],
    ['student', 'polls.index'],
    ['student', 'lost-found.index'],
    ['student', 'suggestions.index'],
    ['admin', 'admin.dashboard'],
    ['admin', 'admin.users'],
    ['admin', 'admin.posts'],
    ['admin', 'admin.reports'],
    ['admin', 'admin.flags'],
    ['admin', 'admin.settings'],
    ['admin', 'admin.banned-words'],
    ['admin', 'admin.activity-logs'],
]);
