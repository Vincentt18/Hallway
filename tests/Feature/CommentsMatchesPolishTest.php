<?php

use App\Models\Comment;
use App\Models\LostFoundItem;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use App\Notifications\LostFoundMatchNotification;
use App\Support\LostFoundMatches;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->student = User::factory()->create(['name' => 'Sam Student']);
    $this->other = User::factory()->create(['name' => 'Olive Other']);
    $this->admin = User::factory()->create(['role' => 'admin']);
});

function cmpThread(User $author, User $replier): array
{
    $post = Post::create(['user_id' => $author->id, 'body' => 'Hello', 'visibility' => 'public']);
    $comment = Comment::create(['post_id' => $post->id, 'user_id' => $author->id, 'body' => 'First comment']);
    $reply = Comment::create(['post_id' => $post->id, 'user_id' => $replier->id, 'parent_id' => $comment->id, 'body' => 'A reply']);

    return [$post, $comment, $reply];
}

function cmpLost(User $owner, string $title, array $extra = []): LostFoundItem
{
    return LostFoundItem::create([
        'user_id' => $owner->id, 'title' => $title, 'description' => 'Please help', 'status' => 'lost', ...$extra,
    ]);
}

function cmpPostFound(User $finder, string $title, string $status = 'found')
{
    return test()->actingAs($finder)->post(route('lost-found.store'), [
        'title' => $title, 'description' => 'Handed in at the office', 'location' => 'Library', 'status' => $status,
    ]);
}

test('authors and administrators see Delete on a comment; others do not', function () {
    [$post, $comment, $reply] = cmpThread($this->student, $this->other);
    $deleteMine = 'data-delete-comment="'.$comment->id.'"';
    $deleteReply = 'data-delete-comment="'.$reply->id.'"';

    $this->actingAs($this->student)->get(route('posts.show', $post))->assertOk()
        ->assertSee($deleteMine, false)->assertDontSee($deleteReply, false);
    $this->actingAs($this->other)->get(route('posts.show', $post))->assertOk()
        ->assertSee($deleteReply, false)->assertDontSee($deleteMine, false);
    $this->actingAs($this->admin)->get(route('posts.show', $post))->assertOk()
        ->assertSee($deleteMine, false)->assertSee($deleteReply, false);
    // The comment count label can be kept up to date by the page.
    $this->actingAs($this->student)->get(route('posts.show', $post))->assertSee('data-comment-count="2"', false);
});

test('deleting a comment takes its replies with it, and only its author or an admin can', function () {
    [$post, $comment, $reply] = cmpThread($this->student, $this->other);

    $this->actingAs($this->other)->deleteJson(route('comments.destroy', $comment))->assertForbidden();
    expect(Comment::count())->toBe(2);

    $this->actingAs($this->student)->deleteJson(route('comments.destroy', $comment))
        ->assertOk()->assertJson(['ok' => true, 'removed' => 2]);
    expect(Comment::count())->toBe(0)
        ->and(Comment::withTrashed()->count())->toBe(2);

    [, , $reply] = cmpThread($this->student, $this->other);
    $this->actingAs($this->admin)->deleteJson(route('comments.destroy', $reply))
        ->assertOk()->assertJson(['removed' => 1]);
});

test('match keywords skip colours, places and filler words, and ignore plurals', function () {
    expect(LostFoundMatches::keywords('Found: Blue water bottles near the gym'))->toBe(['water', 'bottle'])
        ->and(LostFoundMatches::keywords('Black lost item'))->toBe([])
        ->and(LostFoundMatches::keywords('House KEYS'))->toBe(['house', 'key'])
        ->and(LostFoundMatches::keywords('Glasses case'))->toBe(['glasse', 'case']);
});

test('posting a found item tells the people who lost something similar', function () {
    Notification::fake();
    $match = cmpLost($this->other, 'Lost my water bottle');
    $plural = cmpLost($third = User::factory()->create(), 'Two metal bottles');
    cmpLost($this->student, 'My own water bottle'); // the finder's own
    cmpLost(User::factory()->create(), 'Blue hoodie'); // only the colour is shared
    cmpLost($claimed = User::factory()->create(), 'Water bottle', ['status' => 'claimed']);
    $old = cmpLost($gaveUp = User::factory()->create(), 'Water bottle');
    $old->forceFill(['created_at' => now()->subDays(LostFoundMatches::DAYS + 1)])->saveQuietly();

    cmpPostFound($this->student, 'Blue water bottle')
        ->assertSessionHas('status', fn ($status) => str_contains($status, 'We let 2 people who lost something similar know.'));

    $found = LostFoundItem::where('status', 'found')->sole();
    Notification::assertSentTo($this->other, LostFoundMatchNotification::class, function ($notification) use ($found, $match) {
        $data = $notification->toArray($this->other);

        return $data['type'] === 'lost_found_match' && $data['item_id'] === $found->id && $data['lost_item_id'] === $match->id
            && str_contains($data['message'], '"Blue water bottle" was just posted as found (Library). Could it be your "Lost my water bottle"?');
    });
    Notification::assertSentTo($third, LostFoundMatchNotification::class);
    Notification::assertNotSentTo([$this->student, $claimed, $gaveUp], LostFoundMatchNotification::class);
    Notification::assertCount(2);
});

test('lost items do not trigger matches, and blocked people are not told', function () {
    Notification::fake();
    cmpLost($this->other, 'Water bottle');
    cmpPostFound($this->student, 'Water bottle', 'lost')
        ->assertSessionHas('status', fn ($status) => ! str_contains($status, 'We let'));
    Notification::assertNothingSent();

    $this->actingAs($this->other)->post(route('users.block', $this->student));
    cmpPostFound($this->student, 'Steel water bottle');
    Notification::assertNothingSent();
});

test('one person hears once per found item, and at most a few people are told', function () {
    Notification::fake();
    cmpLost($this->other, 'Calculator');
    cmpLost($this->other, 'Graphing calculator');
    cmpPostFound($this->student, 'Calculator');
    Notification::assertSentToTimes($this->other, LostFoundMatchNotification::class, 1);

    User::factory()->count(LostFoundMatches::LIMIT + 2)->create()
        ->each(fn (User $user) => cmpLost($user, 'Calculator'));
    cmpPostFound($this->admin, 'Calculator');
    Notification::assertCount(1 + LostFoundMatches::LIMIT);
});

test('a match notification opens the found item, or says it is gone', function () {
    cmpLost($this->other, 'Water bottle');
    cmpPostFound($this->student, 'Water bottle');
    $found = LostFoundItem::where('status', 'found')->sole();
    $notification = $this->other->notifications()->sole();

    $this->actingAs($this->other)->get(route('notifications.index'))->assertOk()
        ->assertSeeText('Someone found something like your lost item');
    $this->actingAs($this->other)->get(route('notifications.open', $notification->id))
        ->assertRedirect(route('lost-found.index', ['status' => 'found']).'#item-'.$found->id);
    $this->actingAs($this->other)->get(route('lost-found.index', ['status' => 'found']))
        ->assertSee('id="item-'.$found->id.'"', false);

    $found->update(['status' => 'claimed', 'claimed_at' => now()]);
    $this->actingAs($this->other)->get(route('notifications.open', $notification->id))
        ->assertRedirect(route('notifications.index'))
        ->assertSessionHas('error', 'That item has already been claimed or removed.');
});

test('the dashboard charts reports per week for the last 12 weeks', function () {
    $post = Post::create(['user_id' => $this->other->id, 'body' => 'Hello', 'visibility' => 'public']);
    $report = fn ($at) => Report::create(['reporter_id' => $this->student->id, 'reportable_type' => Post::class, 'reportable_id' => $post->id, 'reason' => 'Spam'])
        ->forceFill(['created_at' => $at])->saveQuietly();
    $report(now());
    $report(now());
    $report(now()->startOfWeek()->subWeeks(3)->addDay());
    $report(now()->subWeeks(13)); // too old for the chart

    $page = $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()
        ->assertSee('data-reports-chart', false)
        ->assertSeeText('Reports per week — last 12 weeks')
        ->assertSee('Week of '.now()->startOfWeek()->format('M j').': 2 reports', false)
        ->assertSee('Week of '.now()->startOfWeek()->subWeeks(3)->format('M j').': 1 report<', false)
        ->assertSee('3 reports in the last 12 weeks', false)
        ->assertSeeText('This week');
    expect(substr_count($page->getContent(), '>Week of '))->toBe(12);
});

test('the dashboard says so when there were no reports', function () {
    $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()
        ->assertSeeText('No reports in the last 12 weeks');
});

test('Hallway has a web manifest with the H icon, linked from every layout', function () {
    $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
    expect($manifest['name'])->toBe('Hallway')
        ->and($manifest['start_url'])->toBe('/dashboard')
        ->and($manifest['display'])->toBe('standalone')
        ->and(collect($manifest['icons'])->pluck('sizes')->all())->toBe(['192x192', '512x512']);
    foreach ($manifest['icons'] as $icon) {
        $size = getimagesize(public_path(ltrim($icon['src'], '/')));
        expect($size[0].'x'.$size[1])->toBe($icon['sizes']);
    }

    foreach ([route('login'), url('/')] as $url) {
        $this->get($url)->assertSee('<link rel="manifest" href="'.asset('manifest.webmanifest').'">', false)
            ->assertSee('<meta name="theme-color" content="#4F46E5">', false);
    }
    $this->actingAs($this->student)->get(route('dashboard'))->assertSee('rel="manifest"', false);
});

test('fonts come from Hallway itself, not Google', function () {
    foreach ([route('login'), url('/')] as $url) {
        $response = $this->get($url)->assertDontSee('fonts.googleapis.com', false)->assertDontSee('fonts.gstatic.com', false);
        $csp = $response->headers->get('Content-Security-Policy');
        expect($csp)->toContain("style-src 'self';")->toContain("font-src 'self';")->not->toContain('google');
    }
    $this->actingAs($this->student)->get(route('dashboard'))->assertDontSee('fonts.googleapis.com', false);

    expect(file_get_contents(resource_path('css/app.css')))->toContain("@import '@fontsource-variable/inter';")
        ->and(file_get_contents(base_path('tailwind.config.js')))->toContain('"Inter Variable"');
});

test('page animations skip work when their elements are missing or motion is reduced', function () {
    $js = file_get_contents(resource_path('js/animations.js'));
    expect($js)->toContain("matchMedia('(prefers-reduced-motion: reduce)')")
        ->and(substr_count($js, 'if (calm() || !present('))->toBeGreaterThanOrEqual(4);
});

test('suggested people get a short Add button beside their name, which stays short after Cancel', function () {
    $this->other->forceFill(['section' => $this->student->section])->save();
    $html = $this->actingAs($this->student)->get(route('dashboard'))->assertOk()->getContent();
    expect($html)->toContain('data-compact="1"')
        ->and($html)->toContain('aria-label="Add Olive Other as a friend"');

    $this->actingAs($this->student)->postJson('/friends/'.$this->other->id.'?compact=1')->assertOk()
        ->assertJsonPath('status', 'requested')
        ->assertJson(fn ($json) => $json->where('html', fn ($html) => str_contains($html, 'data-compact="1"'))->etc());
    $this->actingAs($this->student)->deleteJson('/friends/'.$this->other->id.'?compact=1')->assertOk()
        ->assertJson(fn ($json) => $json->where('html', fn ($html) => str_contains($html, '/>Add</button>') || preg_match('/<\/svg>\s*Add\s*<\/button>/', $html) === 1)->etc());
});
