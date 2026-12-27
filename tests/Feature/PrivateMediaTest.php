<?php

use App\Models\Conversation;
use App\Models\Friendship;
use App\Models\GroupFile;
use App\Models\GroupMember;
use App\Models\Message;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\SchoolGroup;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('friends-only post images are served privately to accepted friends only', function () {
    Storage::fake('local');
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
        'body' => 'Friends-only image',
        'visibility' => 'friends',
    ]);
    $image = PostImage::create([
        'post_id' => $post->id,
        'path' => 'posts-private/private.png',
    ]);
    Storage::disk('local')->put($image->path, 'image-data');

    $this->actingAs($stranger)
        ->get(route('posts.image', $image))
        ->assertForbidden();

    $this->actingAs($friend)
        ->get(route('posts.image', $image))
        ->assertOk();
});

test('friends-only and group post images are stored outside the public disk', function () {
    Storage::fake('local');
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('posts.store'), [
            'body' => 'Private post with image',
            'visibility' => 'friends',
            'images' => [UploadedFile::fake()->image('private.png')],
        ])
        ->assertCreated();

    $image = PostImage::firstOrFail();

    expect($image->path)->toStartWith('posts-private/')
        ->and(Storage::disk('local')->exists($image->path))->toBeTrue()
        ->and(Storage::disk('public')->allFiles('posts'))->toBeEmpty();

    $group = SchoolGroup::create([
        'owner_id' => $user->id,
        'name' => 'Science Club',
        'type' => 'club',
    ]);
    GroupMember::create([
        'group_id' => $group->id,
        'user_id' => $user->id,
        'role' => 'owner',
        'status' => 'approved',
    ]);
    $response = $this->postJson(route('posts.store'), [
        'body' => 'Public group post with image',
        'visibility' => 'public',
        'group_id' => $group->id,
        'images' => [UploadedFile::fake()->image('group.png')],
    ])->assertCreated();
    $groupImage = PostImage::where('post_id', $response->json('post_id'))->firstOrFail();

    expect($groupImage->path)->toStartWith('posts-private/')
        ->and(Storage::disk('local')->exists($groupImage->path))->toBeTrue()
        ->and(Storage::disk('public')->allFiles('posts'))->toBeEmpty();
});

test('group files can only be downloaded by approved group members', function () {
    Storage::fake('local');
    $owner = User::factory()->create(['role' => 'teacher']);
    $member = User::factory()->create();
    $stranger = User::factory()->create();
    $group = SchoolGroup::create([
        'owner_id' => $owner->id,
        'name' => 'Science Club',
        'type' => 'club',
    ]);
    GroupMember::create([
        'group_id' => $group->id,
        'user_id' => $member->id,
        'role' => 'member',
        'status' => 'approved',
    ]);
    $file = GroupFile::create([
        'group_id' => $group->id,
        'uploaded_by' => $owner->id,
        'name' => 'club-notes.pdf',
        'path' => 'group-files/club-notes.pdf',
        'mime_type' => 'application/pdf',
        'size' => 4,
    ]);
    Storage::disk('local')->put($file->path, 'notes');

    $this->actingAs($stranger)
        ->get(route('groups.files.download', $file))
        ->assertForbidden();

    $this->actingAs($member)
        ->get(route('groups.files.download', $file))
        ->assertOk();
});

test('message image route returns not found when the message has no image', function () {
    $user = User::factory()->create();
    $conversation = Conversation::create(['type' => 'direct']);
    $conversation->users()->attach($user->id);
    $message = Message::create([
        'conversation_id' => $conversation->id,
        'sender_id' => $user->id,
        'body' => 'Text only',
    ]);

    $this->actingAs($user)
        ->get(route('messages.image', $message))
        ->assertNotFound();
});
