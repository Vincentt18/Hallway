<?php

use App\Models\Conversation;
use App\Models\GroupFile;
use App\Models\Message;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\SchoolGroup;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

test('legacy private media is moved off the public disk', function () {
    Storage::fake('local');
    Storage::fake('public');
    Storage::disk('public')->put('posts/legacy.png', 'post-image');
    Storage::disk('public')->put('messages/legacy.png', 'chat-image');
    Storage::disk('public')->put('messages/collision.png', 'public chat-image');
    Storage::disk('local')->put('messages/collision.png', 'unrelated private file');
    Storage::disk('public')->put('group-files/legacy.pdf', 'group-file');

    $author = User::factory()->create();
    $post = Post::create([
        'user_id' => $author->id,
        'body' => 'Private post',
        'visibility' => 'friends',
    ]);
    $image = PostImage::create(['post_id' => $post->id, 'path' => 'posts/legacy.png']);
    $conversation = Conversation::create(['type' => 'direct']);
    $conversation->users()->attach($author->id);
    $message = Message::create([
        'conversation_id' => $conversation->id,
        'sender_id' => $author->id,
        'body' => 'Message',
        'image' => 'messages/legacy.png',
    ]);
    $collisionMessage = Message::create([
        'conversation_id' => $conversation->id,
        'sender_id' => $author->id,
        'body' => 'Another message',
        'image' => 'messages/collision.png',
    ]);
    $group = SchoolGroup::create([
        'owner_id' => $author->id,
        'name' => 'Science Club',
        'type' => 'club',
    ]);
    $file = GroupFile::create([
        'group_id' => $group->id,
        'uploaded_by' => $author->id,
        'name' => 'legacy.pdf',
        'path' => 'group-files/legacy.pdf',
        'mime_type' => 'application/pdf',
        'size' => 10,
    ]);

    expect(Artisan::call('media:secure-private'))->toBe(0);

    $image->refresh();
    expect($image->path)->toStartWith('posts-private/')
        ->and(Storage::disk('local')->exists($image->path))->toBeTrue()
        ->and(Storage::disk('public')->exists('posts/legacy.png'))->toBeFalse()
        ->and(Storage::disk('local')->exists($message->image))->toBeTrue()
        ->and(Storage::disk('public')->exists('messages/legacy.png'))->toBeFalse()
        ->and($collisionMessage->fresh()->image)->toStartWith('private-media/')
        ->and(Storage::disk('local')->get($collisionMessage->fresh()->image))->toBe('public chat-image')
        ->and(Storage::disk('local')->get('messages/collision.png'))->toBe('unrelated private file')
        ->and(Storage::disk('public')->exists('messages/collision.png'))->toBeFalse()
        ->and(Storage::disk('local')->exists($file->path))->toBeTrue()
        ->and(Storage::disk('public')->exists('group-files/legacy.pdf'))->toBeFalse();
});
