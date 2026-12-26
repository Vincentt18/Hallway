<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\SchoolGroup;
use App\Models\User;

beforeEach(function () {
    $this->viewer = User::factory()->create(['status' => 'approved']);
    $this->author = User::factory()->create(['status' => 'approved']);

    // 12 top-level comments, then the newest top-level comment with 1 reply, plus 1 deleted
    // comment: 14 visible in total. Cards show the 10 newest top-level comments, so the
    // replied-to comment is created last to make sure it is among them.
    $this->addThread = function (Post $post): void {
        for ($i = 0; $i < 12; $i++) {
            Comment::create(['post_id' => $post->id, 'user_id' => $this->viewer->id, 'body' => "filler {$i}"]);
        }
        Comment::create(['post_id' => $post->id, 'user_id' => $this->viewer->id, 'body' => 'deleted one'])->delete();
        $parent = Comment::create(['post_id' => $post->id, 'user_id' => $this->viewer->id, 'body' => 'TOP-LEVEL-COMMENT']);
        Comment::create(['post_id' => $post->id, 'user_id' => $this->author->id, 'parent_id' => $parent->id, 'body' => 'THE-ONLY-REPLY']);
    };
});

test('replies appear once and the count includes every comment', function (string $page) {
    $group = SchoolGroup::create(['owner_id' => $this->author->id, 'name' => 'Club', 'type' => 'club', 'is_private' => false]);
    $post = Post::create([
        'user_id' => $this->author->id,
        'group_id' => $page === 'group' ? $group->id : null,
        'body' => 'Post under test',
        'visibility' => 'public',
        'is_pinned' => $page === 'pinned announcement',
        'is_announcement' => $page === 'pinned announcement',
    ]);
    ($this->addThread)($post);

    $url = match ($page) {
        'group' => route('groups.show', $group),
        'profile' => route('profile.show', $this->author),
        default => route('dashboard'),
    };
    $html = $this->actingAs($this->viewer)->get($url)->assertOk()->getContent();

    expect(substr_count($html, 'THE-ONLY-REPLY'))->toBe(1)
        ->and($html)->toContain('14 comments')
        ->and($html)->not->toContain('deleted one');
})->with(['feed', 'pinned announcement', 'group', 'profile']);

test('a single comment is labelled in the singular', function () {
    $post = Post::create(['user_id' => $this->author->id, 'body' => 'One comment', 'visibility' => 'public']);
    Comment::create(['post_id' => $post->id, 'user_id' => $this->viewer->id, 'body' => 'only']);

    $this->actingAs($this->viewer)
        ->get(route('dashboard'))
        ->assertSee('1 comment')
        ->assertDontSee('1 comments');
});

test('the card offers "View all comments" only when some comments are hidden', function () {
    $busy = Post::create(['user_id' => $this->author->id, 'body' => 'Busy post', 'visibility' => 'public']);
    ($this->addThread)($busy); // 13 top-level comments, 10 shown
    $quiet = Post::create(['user_id' => $this->author->id, 'body' => 'Quiet post', 'visibility' => 'public']);
    for ($i = 0; $i < Post::CARD_COMMENT_LIMIT; $i++) {
        Comment::create(['post_id' => $quiet->id, 'user_id' => $this->viewer->id, 'body' => "q{$i}"]);
    }

    $html = $this->actingAs($this->viewer)->get(route('dashboard'))->assertOk()->getContent();

    // The comment form posts to the same URL, so look for the button's own attribute.
    expect($html)->toContain('View all 14 comments')
        ->and($html)->toContain('data-comments-target="'.$busy->id.'"')
        ->and($html)->not->toContain('data-comments-target="'.$quiet->id.'"');
});

test('"View all comments" returns every comment once, replies included', function () {
    $post = Post::create(['user_id' => $this->author->id, 'body' => 'Busy post', 'visibility' => 'public']);
    ($this->addThread)($post);

    $response = $this->actingAs($this->viewer)
        ->getJson(route('posts.comments.index', $post))
        ->assertOk()
        ->assertJson(['count' => 14]);
    $html = $response->json('html');

    // filler 0 and 1 are the oldest top-level comments, hidden on the card.
    expect($html)->toContain('filler 0')
        ->and($html)->toContain('filler 1')
        ->and(substr_count($html, 'THE-ONLY-REPLY'))->toBe(1)
        ->and($html)->not->toContain('deleted one')
        ->and(substr_count($html, 'data-reply-comment'))->toBe(14);
});

test('"View all comments" respects post visibility', function () {
    $friendsOnly = Post::create(['user_id' => $this->author->id, 'body' => 'Friends only', 'visibility' => 'friends']);
    $group = SchoolGroup::create(['owner_id' => $this->author->id, 'name' => 'Secret', 'type' => 'club', 'is_private' => true]);
    $groupPost = Post::create(['user_id' => $this->author->id, 'group_id' => $group->id, 'body' => 'Members only', 'visibility' => 'group']);

    foreach ([$friendsOnly, $groupPost] as $post) {
        $this->actingAs($this->viewer)
            ->getJson(route('posts.comments.index', $post))
            ->assertForbidden();
    }
});

test('"View all comments" escapes comment text', function () {
    $post = Post::create(['user_id' => $this->author->id, 'body' => 'Post', 'visibility' => 'public']);
    Comment::create(['post_id' => $post->id, 'user_id' => $this->viewer->id, 'body' => '<img src=x onerror=alert(1)>']);

    $html = $this->actingAs($this->viewer)->getJson(route('posts.comments.index', $post))->json('html');

    expect($html)->not->toContain('<img src=x')
        ->and($html)->toContain('&lt;img src=x onerror=alert(1)&gt;');
});
