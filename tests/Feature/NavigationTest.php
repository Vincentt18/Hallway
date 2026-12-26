<?php

use App\Models\ContentFlag;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Post;
use App\Models\Report;
use App\Models\SchoolGroup;
use App\Models\User;

beforeEach(function () {
    $this->student = User::factory()->create(['status' => 'approved']);
    $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
});

/** The links of one navigation region, keyed by label, with whether each is the current page. */
function navLinks(string $html, string $region): array
{
    $dom = new DOMDocument;
    @$dom->loadHTML($html);
    $xpath = new DOMXPath($dom);
    $container = match ($region) {
        'sidebar' => '//aside[@aria-label="Main navigation"]',
        'menu' => '//*[@id="mobile-menu"]',
        'bar' => '//div[contains(@class,"lg:hidden")]/nav[@aria-label="Main navigation"]',
    };

    $links = [];
    foreach ($xpath->query($container.'//a') as $link) {
        $label = trim(preg_replace('/\s+/', ' ', $link->textContent));
        $links[$label] = [
            'href' => $link->getAttribute('href'),
            'current' => $link->getAttribute('aria-current') === 'page',
        ];
    }

    return $links;
}

test('every section is reachable from the sidebar and the phone menu on every page', function (string $page) {
    $html = $this->actingAs($this->student)->get(route($page))->assertOk()->getContent();

    foreach (['sidebar', 'menu'] as $region) {
        $labels = array_keys(navLinks($html, $region));
        foreach (['Home', 'Messages', 'Groups', 'Events', 'Friends', 'Polls', 'Lost & Found', 'Suggestions'] as $section) {
            expect($labels)->toContain($section);
        }
    }

    // The phone menu also leads to the profile, settings and sign-out.
    $menu = navLinks($html, 'menu');
    expect($menu)->toHaveKey('Settings')
        ->and(collect($menu)->pluck('href'))->toContain(route('profile.show', $this->student));
    expect($html)->toContain('Log out');
})->with(['dashboard', 'polls.index', 'lost-found.index', 'suggestions.index', 'events.index', 'messages.index']);

test('the bottom bar has Home, Groups, a post button, Messages and Menu', function () {
    $html = $this->actingAs($this->student)->get(route('events.index'))->getContent();
    $bar = navLinks($html, 'bar');

    expect(array_keys($bar))->toBe(['Home', 'Groups', '', 'Messages'])
        ->and($bar['']['href'])->toBe(route('dashboard').'#compose');
    expect($html)->toContain('aria-label="Create post"')->toContain('aria-controls="mobile-menu"');
});

test('the current section is marked, and only that one', function (string $page, string $label) {
    $html = $this->actingAs($this->student)->get(route($page))->getContent();

    foreach (['sidebar', 'menu'] as $region) {
        $current = collect(navLinks($html, $region))->filter(fn ($link) => $link['current'])->keys()->all();
        expect($current)->toBe([$label]);
    }
})->with([
    ['dashboard', 'Home'],
    ['groups.index', 'Groups'],
    ['events.index', 'Events'],
    ['polls.index', 'Polls'],
    ['lost-found.index', 'Lost & Found'],
]);

test('the bottom bar highlights its own tab, not always Home', function () {
    $bar = navLinks($this->actingAs($this->student)->get(route('groups.index'))->getContent(), 'bar');

    expect($bar['Groups']['current'])->toBeTrue()
        ->and($bar['Home']['current'])->toBeFalse();
});

test('group pages get the "+" post shortcut when you can post there', function () {
    $group = SchoolGroup::create(['owner_id' => $this->student->id, 'name' => 'Club', 'type' => 'club', 'is_private' => false]);
    $group->members()->attach($this->student->id, ['role' => 'owner', 'status' => 'approved']);

    $this->actingAs($this->student)->get(route('groups.show', $group))->assertSee('data-post-form', false);
});

test('students do not see the admin section', function () {
    $html = $this->actingAs($this->student)->get(route('dashboard'))->getContent();

    expect(array_keys(navLinks($html, 'sidebar')))->not->toContain('Review queue')->not->toContain('Overview');
});

test('admins see the admin section with counts of what needs attention', function () {
    User::factory()->count(2)->create(['status' => 'pending']);
    $post = Post::create(['user_id' => $this->student->id, 'body' => 'Hi', 'visibility' => 'public']);
    Report::create(['reporter_id' => $this->student->id, 'reportable_type' => Post::class, 'reportable_id' => $post->id, 'reason' => 'Spam']);
    ContentFlag::raise($post, $this->student, 'darn');

    $html = $this->actingAs($this->admin)->get(route('admin.users'))->getContent();
    $sidebar = navLinks($html, 'sidebar');

    expect($sidebar)->toHaveKeys(['Overview', 'Users 2 new', 'Reports 1 new', 'Review queue 1 new', 'Posts', 'Banned words', 'Activity log', 'Settings'])
        ->and($sidebar['Users 2 new']['current'])->toBeTrue();
});

test('messages show how many conversations have unread messages', function () {
    $friend = User::factory()->create(['status' => 'approved']);
    $conversation = Conversation::create(['type' => 'direct']);
    $conversation->users()->attach([$this->student->id, $friend->id]);
    Message::create(['conversation_id' => $conversation->id, 'sender_id' => $friend->id, 'body' => 'one']);
    Message::create(['conversation_id' => $conversation->id, 'sender_id' => $friend->id, 'body' => 'two']);
    // The student's own messages never count as unread.
    $other = Conversation::create(['type' => 'direct']);
    $other->users()->attach([$this->student->id, $friend->id]);
    Message::create(['conversation_id' => $other->id, 'sender_id' => $this->student->id, 'body' => 'mine']);

    $sidebar = navLinks($this->actingAs($this->student)->get(route('dashboard'))->getContent(), 'sidebar');
    expect($sidebar)->toHaveKey('Messages 1 new');

    // Opening the conversation marks it read.
    $this->travel(1)->seconds();
    $this->get(route('messages.show', $conversation))->assertOk();
    $sidebar = navLinks($this->get(route('dashboard'))->getContent(), 'sidebar');
    expect($sidebar)->toHaveKey('Messages');
});

test('the top bar keeps search and account links but no duplicate section tabs', function () {
    $html = $this->actingAs($this->student)->get(route('dashboard'))->getContent();
    $header = substr($html, strpos($html, '<header'), strpos($html, '</header>') - strpos($html, '<header'));

    expect($header)
        ->toContain('role="search"')
        ->toContain(route('profile.show', $this->student))
        ->toContain(route('profile.edit'))
        ->not->toContain(route('friends.index'))
        ->not->toContain(route('messages.index'));
});
