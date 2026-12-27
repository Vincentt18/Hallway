<?php

use App\Models\Friendship;
use App\Models\Like;
use App\Models\Post;
use App\Models\User;

test('friends-only posts are visible only to the author and accepted friends', function () {
    $author = User::factory()->create();
    $friend = User::factory()->create();
    $stranger = User::factory()->create();
    Friendship::create([
        'requester_id' => $author->id,
        'addressee_id' => $friend->id,
        'status' => 'accepted',
    ]);
    $post = Post::create([
        'user_id' => $author->id,
        'body' => 'Friends-only update',
        'visibility' => 'friends',
    ]);

    expect(Post::visibleTo($friend)->whereKey($post->id)->exists())->toBeTrue()
        ->and(Post::visibleTo($stranger)->whereKey($post->id)->exists())->toBeFalse()
        ->and(Post::visibleTo($author)->whereKey($post->id)->exists())->toBeTrue();
});

test('profile posts show aggregate like counts and whether the viewer liked them', function () {
    $author = User::factory()->create();
    $viewer = User::factory()->create();
    $post = Post::create([
        'user_id' => $author->id,
        'body' => 'A profile update',
        'visibility' => 'public',
    ]);
    Like::create([
        'user_id' => $viewer->id,
        'likeable_id' => $post->id,
        'likeable_type' => Post::class,
    ]);

    $this->actingAs($viewer)
        ->get(route('profile.show', $author))
        ->assertOk()
        ->assertSee('data-like-count class="empty:hidden">1</span>', false)
        ->assertSee('text-primary-600', false);
});
