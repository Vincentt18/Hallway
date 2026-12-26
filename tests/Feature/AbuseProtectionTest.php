<?php

use App\Models\Conversation;
use App\Models\GroupMember;
use App\Models\Post;
use App\Models\SchoolGroup;
use App\Models\User;
use App\Notifications\FriendRequestNotification;
use App\Notifications\PostActivityNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->bully = User::factory()->create(['status' => 'approved']);
    $this->victim = User::factory()->create(['status' => 'approved']);
});

// --- Notification flooding ---

test('liking and unliking repeatedly notifies the author only once', function () {
    $post = Post::create(['user_id' => $this->victim->id, 'body' => 'My post', 'visibility' => 'public']);

    for ($i = 0; $i < 20; $i++) {
        $this->actingAs($this->bully)->postJson(route('posts.like', $post))->assertOk();
    }

    expect($this->victim->notifications()->where('type', PostActivityNotification::class)->count())->toBe(1);
});

test('different people liking a post each still notify the author', function () {
    $post = Post::create(['user_id' => $this->victim->id, 'body' => 'My post', 'visibility' => 'public']);
    $fans = User::factory()->count(3)->create(['status' => 'approved']);

    foreach ($fans as $fan) {
        $this->actingAs($fan)->postJson(route('posts.like', $post))->assertOk();
    }

    expect($this->victim->notifications()->count())->toBe(3);
});

test('sending and cancelling friend requests notifies at most once a day', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->actingAs($this->bully)->postJson(route('friends.send', $this->victim))->assertOk();
        $this->actingAs($this->bully)->deleteJson(route('friends.remove', $this->victim))->assertOk();
    }
    expect($this->victim->notifications()->where('type', FriendRequestNotification::class)->count())->toBe(1);

    $this->travel(25)->hours();
    $this->actingAs($this->bully)->postJson(route('friends.send', $this->victim))->assertOk();

    expect($this->victim->notifications()->where('type', FriendRequestNotification::class)->count())->toBe(2);
});

// --- Rate limits ---

test('each rate limit has its own counter', function () {
    // Before the fix every throttled route shared one counter per user, so 10 chat
    // messages used up the 10-per-minute posting limit.
    $conversation = Conversation::create(['type' => 'direct']);
    $conversation->users()->attach([$this->bully->id, $this->victim->id]);

    for ($i = 0; $i < 10; $i++) {
        $this->actingAs($this->bully)->postJson(route('messages.store', $conversation), ['body' => "hi {$i}"])->assertCreated();
    }

    $this->actingAs($this->bully)
        ->postJson(route('posts.store'), ['body' => 'First post this minute', 'visibility' => 'public'])
        ->assertCreated();
});

test('likes are limited to 60 a minute', function () {
    $post = Post::create(['user_id' => $this->victim->id, 'body' => 'My post', 'visibility' => 'public']);

    for ($i = 0; $i < 60; $i++) {
        $this->actingAs($this->bully)->postJson(route('posts.like', $post))->assertOk();
    }

    $this->actingAs($this->bully)->postJson(route('posts.like', $post))->assertTooManyRequests();
});

test('friend requests are limited to 10 a minute', function () {
    $targets = User::factory()->count(11)->create(['status' => 'approved']);

    foreach ($targets->take(10) as $target) {
        $this->actingAs($this->bully)->postJson(route('friends.send', $target))->assertOk();
    }

    $this->actingAs($this->bully)->postJson(route('friends.send', $targets->last()))->assertTooManyRequests();
});

test('uploads are limited to 10 a minute across group files and lost and found', function () {
    Storage::fake('local');
    Storage::fake('public');
    $group = SchoolGroup::create(['owner_id' => $this->victim->id, 'name' => 'Club', 'type' => 'club', 'is_private' => false]);
    GroupMember::create(['group_id' => $group->id, 'user_id' => $this->bully->id, 'role' => 'member', 'status' => 'approved']);

    for ($i = 0; $i < 9; $i++) {
        $this->actingAs($this->bully)
            ->post(route('groups.files.store', $group), ['file' => UploadedFile::fake()->create("f{$i}.pdf", 10, 'application/pdf')])
            ->assertRedirect();
    }
    $this->actingAs($this->bully)
        ->post(route('lost-found.store'), ['title' => 'Bag', 'description' => 'Blue bag', 'status' => 'lost', 'photo' => UploadedFile::fake()->image('bag.jpg')])
        ->assertRedirect();

    $this->actingAs($this->bully)
        ->post(route('groups.files.store', $group), ['file' => UploadedFile::fake()->create('one-too-many.pdf', 10, 'application/pdf')])
        ->assertTooManyRequests();
});

// --- Accessibility ---

test('everyday form fields have accessible labels', function () {
    Post::create(['user_id' => $this->victim->id, 'body' => 'A post', 'visibility' => 'public']);

    $this->actingAs($this->bully)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('aria-label="Write a post"', false)
        ->assertSee('aria-label="Who can see this post"', false)
        ->assertSee('aria-label="Write a comment"', false)
        ->assertSee('aria-label="Search"', false);

    $this->actingAs($this->bully)
        ->get(route('lost-found.index'))
        ->assertOk()
        ->assertSee('aria-label="Item name"', false)
        ->assertSee('aria-label="Description of the item"', false);
});

test('file pickers are reachable by keyboard', function () {
    $conversation = Conversation::create(['type' => 'direct']);
    $conversation->users()->attach([$this->bully->id, $this->victim->id]);

    foreach ([route('dashboard'), route('messages.show', $conversation)] as $url) {
        $html = $this->actingAs($this->bully)->get($url)->assertOk()->getContent();
        // display:none (Tailwind "hidden") removes an input from the tab order.
        expect($html)->not->toMatch('/<input type="file"[^>]*class="hidden"/')
            ->and($html)->toMatch('/<input type="file"[^>]*sr-only/');
    }
});
