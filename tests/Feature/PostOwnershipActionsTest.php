<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;

beforeEach(function () {
    $this->owner = User::factory()->create(['status' => 'approved']);
    $this->other = User::factory()->create(['status' => 'approved']);
    $this->post = Post::create(['user_id' => $this->owner->id, 'body' => 'Original', 'visibility' => 'public']);
});

test('the author can edit their post', function () {
    $this->actingAs($this->owner)
        ->patchJson(route('posts.update', $this->post), ['body' => 'Edited', 'visibility' => 'public'])
        ->assertOk();

    expect($this->post->refresh()->body)->toBe('Edited');
});

test('someone else cannot edit the post', function () {
    $this->actingAs($this->other)
        ->patchJson(route('posts.update', $this->post), ['body' => 'Hijacked', 'visibility' => 'public'])
        ->assertForbidden();

    expect($this->post->refresh()->body)->toBe('Original');
});

test('the author can delete their post', function () {
    $this->actingAs($this->owner)
        ->deleteJson(route('posts.destroy', $this->post))
        ->assertOk();

    expect(Post::find($this->post->id))->toBeNull();
});

test('someone else cannot delete the post', function () {
    $this->actingAs($this->other)
        ->deleteJson(route('posts.destroy', $this->post))
        ->assertForbidden();

    expect(Post::find($this->post->id))->not->toBeNull();
});

test('comment authors can delete their comment and others cannot', function () {
    $comment = Comment::create(['post_id' => $this->post->id, 'user_id' => $this->other->id, 'body' => 'Nice']);

    $this->actingAs($this->owner)
        ->deleteJson(route('comments.destroy', $comment))
        ->assertForbidden();

    $this->actingAs($this->other)
        ->deleteJson(route('comments.destroy', $comment))
        ->assertOk();

    expect(Comment::find($comment->id))->toBeNull();
});
