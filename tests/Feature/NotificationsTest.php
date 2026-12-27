<?php

use App\Models\Comment;
use App\Models\Event;
use App\Models\GroupMember;
use App\Models\Post;
use App\Models\SchoolGroup;
use App\Models\Suggestion;
use App\Models\User;
use App\Notifications\EventChangedNotification;
use App\Notifications\FriendRequestNotification;
use App\Notifications\GroupDeletedNotification;
use App\Notifications\ModerationWarningNotification;
use App\Notifications\PostActivityNotification;
use App\Notifications\SuggestionRespondedNotification;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->student = User::factory()->create();
    $this->other = User::factory()->create(['name' => 'Olive Other']);
    $this->teacher = User::factory()->create(['role' => 'teacher']);
});

/** The newest notification of this user. */
function latestNotification(User $user)
{
    return $user->notifications()->latest()->first();
}

test('each kind of notification opens the page it is about and is marked read', function () {
    $post = Post::create(['user_id' => $this->student->id, 'body' => 'My project', 'visibility' => 'public']);
    $event = Event::create(['creator_id' => $this->teacher->id, 'title' => 'Fair', 'starts_at' => now()->addWeek()]);
    $suggestion = Suggestion::create(['user_id' => $this->student->id, 'body' => 'Longer library hours please', 'response' => 'We will try it.']);

    $cases = [
        [new PostActivityNotification($this->other, $post, 'like'), route('posts.show', $post)],
        [new PostActivityNotification($this->other, $post, 'comment'), route('posts.show', $post).'#comments'],
        [new FriendRequestNotification($this->other), route('friends.index')],
        [new EventChangedNotification($event, 'updated'), route('events.show', $event)],
        [new EventChangedNotification($event, 'cancelled'), route('events.index')],
        [new GroupDeletedNotification('Chess Club'), route('groups.index')],
        [new SuggestionRespondedNotification($suggestion), route('suggestions.index')],
        [new ModerationWarningNotification('Please keep it kind.'), route('terms')],
    ];

    foreach ($cases as [$notification, $target]) {
        $this->student->notify($notification);
        $item = latestNotification($this->student);

        $this->actingAs($this->student)->get(route('notifications.open', $item->id))->assertRedirect($target);
        expect($item->fresh()->read_at)->not->toBeNull();
    }
});

test('the list links each notification, shows when it came and marks unread ones', function () {
    $post = Post::create(['user_id' => $this->student->id, 'body' => 'My project', 'visibility' => 'public']);
    $this->student->notify(new PostActivityNotification($this->other, $post, 'comment'));
    $item = latestNotification($this->student);

    $this->actingAs($this->student)->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('href="'.route('notifications.open', $item->id).'"', false)
        ->assertSee('Unread: ', false)
        ->assertSee('data-unread="1"', false)
        ->assertSee('<time datetime="'.$item->created_at->toIso8601String().'"', false)
        ->assertSee('Olive Other commented on your post.')
        ->assertSee('Mark all as read')
        // Not kept by the browser, so going Back after opening one shows it as read.
        ->assertHeader('Cache-Control', 'no-store, private');

    $this->actingAs($this->student)->get(route('notifications.open', $item->id));

    $this->actingAs($this->student)->get(route('notifications.index'))
        ->assertSee('data-unread="0"', false)
        ->assertDontSee('Unread: ', false)
        ->assertDontSee('Mark all as read');
});

test('a notification about a deleted or hidden post explains instead of failing', function () {
    $post = Post::create(['user_id' => $this->student->id, 'body' => 'Soon gone', 'visibility' => 'public']);
    $this->student->notify(new PostActivityNotification($this->other, $post, 'like'));
    $post->delete();

    $this->actingAs($this->student)->get(route('notifications.open', latestNotification($this->student)->id))
        ->assertRedirect(route('notifications.index'))
        ->assertSessionHas('error', 'That post is no longer available.');

    $event = Event::create(['creator_id' => $this->teacher->id, 'title' => 'Fair', 'starts_at' => now()->addWeek()]);
    $this->student->notify(new EventChangedNotification($event, 'updated'));
    $event->delete();

    $this->actingAs($this->student)->get(route('notifications.open', latestNotification($this->student)->id))
        ->assertRedirect(route('notifications.index'))
        ->assertSessionHas('error', 'That event has been cancelled or removed.');
});

test('nobody can open someone else\'s notification', function () {
    $this->other->notify(new GroupDeletedNotification('Chess Club'));
    $item = latestNotification($this->other);

    $this->actingAs($this->student)->get(route('notifications.open', $item->id))->assertNotFound();
    expect($item->fresh()->read_at)->toBeNull();
});

test('a notification with nothing to open can still be marked read on its own', function () {
    $this->student->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\\Notifications\\SomethingOld',
        'data' => ['title' => 'Old news', 'message' => 'From before links existed.'],
    ]);
    $item = latestNotification($this->student);

    $html = $this->actingAs($this->student)->get(route('notifications.index'))->assertSee('Old news')->getContent();
    expect($html)->not->toContain(route('notifications.open', $item->id))
        ->and($html)->toContain('action="'.route('notifications.read', $item->id).'"');

    $this->actingAs($this->student)->from(route('notifications.index'))
        ->post(route('notifications.read', $item->id))
        ->assertRedirect(route('notifications.index'));
    expect($item->fresh()->read_at)->not->toBeNull();
});

test('mark all as read works as a plain form and for scripts', function () {
    $this->student->notify(new GroupDeletedNotification('Chess Club'));
    $this->student->notify(new GroupDeletedNotification('Choir'));

    $this->actingAs($this->student)->post(route('notifications.read-all'))
        ->assertRedirect(route('notifications.index'))
        ->assertSessionHas('status', 'All notifications marked as read.');
    expect($this->student->unreadNotifications()->count())->toBe(0);

    $this->student->notify(new GroupDeletedNotification('Band'));
    $this->actingAs($this->student)->postJson(route('notifications.read-all'))->assertOk()->assertJson(['ok' => true]);
    expect($this->student->unreadNotifications()->count())->toBe(0);
});

/*
 * A post's own page
 */

test('a post has its own page with every comment', function () {
    $post = Post::create(['user_id' => $this->other->id, 'body' => 'Big discussion', 'visibility' => 'public']);
    foreach (range(1, Post::CARD_COMMENT_LIMIT + 3) as $i) {
        Comment::create(['post_id' => $post->id, 'user_id' => $this->teacher->id, 'body' => "Comment number {$i}"]);
    }

    $this->actingAs($this->student)->get(route('posts.show', $post))
        ->assertOk()
        ->assertSee('Big discussion')
        ->assertSee('Comment number 1')
        ->assertSee('Comment number '.(Post::CARD_COMMENT_LIMIT + 3))
        ->assertDontSee('View all', false)
        ->assertSee('id="comments"', false);

    // Each post's time links to its page, in the feed too.
    $this->actingAs($this->student)->get(route('dashboard'))->assertSee('href="'.route('posts.show', $post).'"', false);
});

test('a post page is only shown to people who may see the post', function () {
    $friendsOnly = Post::create(['user_id' => $this->other->id, 'body' => 'Friends only post', 'visibility' => 'friends']);
    $group = SchoolGroup::create(['owner_id' => $this->teacher->id, 'name' => 'Staff room', 'type' => 'general', 'is_private' => true]);
    $groupPost = Post::create(['user_id' => $this->teacher->id, 'group_id' => $group->id, 'body' => 'Staff only', 'visibility' => 'group']);

    $this->actingAs($this->student)->get(route('posts.show', $friendsOnly))->assertNotFound();
    $this->actingAs($this->student)->get(route('posts.show', $groupPost))->assertNotFound();

    GroupMember::create(['group_id' => $group->id, 'user_id' => $this->student->id, 'role' => 'member', 'status' => 'approved']);
    $this->actingAs($this->student)->get(route('posts.show', $groupPost))
        ->assertOk()->assertSee('Posted in')->assertSee('Staff room');
});

/*
 * The side column on phones and tablets
 */

test('phones get the side column as a strip two posts into the feed', function () {
    foreach (['First post', 'Second post', 'Third post'] as $i => $body) {
        Post::create(['user_id' => $this->other->id, 'body' => $body, 'visibility' => 'public', 'created_at' => now()->subMinutes(10 - $i)]);
    }

    $html = $this->actingAs($this->student)->get(route('dashboard'))->getContent();
    $strip = strpos($html, 'data-around-school');

    expect($strip)->not->toBeFalse()
        ->and(substr_count($html, 'data-around-school'))->toBe(1)
        ->and($html)->toContain('class="-mx-3 xl:hidden sm:mx-0" aria-labelledby="around-school-title" data-around-school')
        // Newest first: two posts, then the strip, then the rest.
        ->and(strpos($html, 'Second post'))->toBeLessThan($strip)
        ->and(strpos($html, 'First post'))->toBeGreaterThan($strip)
        ->and(substr($html, $strip, 4000))->toContain('Upcoming')->toContain('Your groups');
});

test('the strip still shows when the feed has fewer than two posts, and not on later pages', function () {
    $this->actingAs($this->student)->get(route('dashboard'))->assertSee('data-around-school', false);

    foreach (range(1, 12) as $i) {
        Post::create(['user_id' => $this->other->id, 'body' => "Post {$i}", 'visibility' => 'public']);
    }
    $this->actingAs($this->student)->get(route('dashboard', ['page' => 2]))->assertOk()->assertDontSee('data-around-school', false);
});
