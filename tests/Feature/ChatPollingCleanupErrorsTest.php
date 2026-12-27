<?php

use App\Models\Conversation;
use App\Models\Event;
use App\Models\GroupFile;
use App\Models\GroupMember;
use App\Models\LostFoundItem;
use App\Models\Message;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\SchoolGroup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
});

/** Store a file and return its path. */
function cpeFile(string $disk, string $path): string
{
    Storage::disk($disk)->put($path, 'bytes');

    return $path;
}

function cpePostWithImage(User $author, string $path, array $attributes = []): Post
{
    $post = Post::create(['user_id' => $author->id, 'body' => 'Photo', 'visibility' => 'public'] + $attributes);
    PostImage::create(['post_id' => $post->id, 'path' => $path]);

    return $post;
}

test('deleting an event removes its cover photo', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $event = Event::create([
        'creator_id' => $teacher->id,
        'title' => 'Fair',
        'cover' => cpeFile('public', 'events/fair.jpg'),
        'starts_at' => now()->subDays(2),
        'ends_at' => now()->subDay(),
    ]);

    $this->actingAs($teacher)->delete(route('events.destroy', $event))->assertRedirect(route('events.index'));

    Storage::disk('public')->assertMissing('events/fair.jpg');
    expect(Event::withTrashed()->find($event->id)->cover)->toBeNull();
});

test('deleting a group removes its shared files and the photos of its posts', function () {
    $owner = User::factory()->create(['role' => 'teacher']);
    $group = SchoolGroup::create(['owner_id' => $owner->id, 'name' => 'Science Club', 'type' => 'club']);
    GroupMember::create(['group_id' => $group->id, 'user_id' => $owner->id, 'role' => 'owner', 'status' => 'approved']);
    $file = GroupFile::create([
        'group_id' => $group->id, 'uploaded_by' => $owner->id, 'name' => 'notes.pdf',
        'path' => cpeFile('local', 'group-files/notes.pdf'), 'mime_type' => 'application/pdf', 'size' => 5,
    ]);
    $post = cpePostWithImage($owner, cpeFile('local', 'posts-private/club.jpg'), ['group_id' => $group->id]);
    $outside = cpePostWithImage($owner, cpeFile('public', 'posts/mine.jpg'));

    $this->actingAs($owner)
        ->delete(route('groups.destroy', $group), ['confirm_name' => 'Science Club'])
        ->assertSessionHasNoErrors();

    Storage::disk('local')->assertMissing(['group-files/notes.pdf', 'posts-private/club.jpg']);
    Storage::disk('public')->assertExists('posts/mine.jpg');
    expect(GroupFile::find($file->id))->toBeNull()
        ->and(Post::find($post->id))->toBeNull()
        ->and(Post::find($outside->id))->not->toBeNull();
});

test('a post removed by an administrator or a deleted chat message loses its picture', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $author = User::factory()->create();
    $post = cpePostWithImage($author, cpeFile('public', 'posts/bad.jpg'));

    $this->actingAs($admin)->delete(route('admin.posts.delete', $post));
    Storage::disk('public')->assertMissing('posts/bad.jpg');

    $conversation = Conversation::create(['type' => 'direct']);
    $conversation->users()->attach($author->id);
    $message = Message::create([
        'conversation_id' => $conversation->id, 'sender_id' => $author->id, 'body' => '',
        'image' => cpeFile('local', 'messages/pic.jpg'),
    ]);
    $message->delete();
    Storage::disk('local')->assertMissing('messages/pic.jpg');
});

test('an account an administrator deletes loses its pictures but keeps its posts', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $student = User::factory()->create([
        'avatar' => cpeFile('public', 'avatars/me.jpg'),
        'cover' => cpeFile('public', 'covers/me.jpg'),
    ]);
    cpePostWithImage($student, cpeFile('public', 'posts/kept.jpg'));

    $this->actingAs($admin)->delete(route('admin.users.delete', $student));

    Storage::disk('public')->assertMissing(['avatars/me.jpg', 'covers/me.jpg']);
    Storage::disk('public')->assertExists('posts/kept.jpg');
    expect(User::withTrashed()->find($student->id))->avatar->toBeNull()->cover->toBeNull();
});

test('an account its owner deletes takes all its photos and files with it', function () {
    $student = User::factory()->create(['avatar' => cpeFile('public', 'avatars/gone.jpg')]);
    $other = User::factory()->create();
    cpePostWithImage($student, cpeFile('local', 'posts-private/gone.jpg'), ['visibility' => 'friends']);
    $kept = cpePostWithImage($other, cpeFile('public', 'posts/other.jpg'));
    Event::create([
        'creator_id' => $student->id, 'title' => 'Party', 'cover' => cpeFile('public', 'events/gone.jpg'),
        'starts_at' => now()->addDay(), 'ends_at' => now()->addDays(2),
    ]);
    LostFoundItem::create([
        'user_id' => $student->id, 'title' => 'Bag', 'description' => 'Blue bag',
        'photo' => cpeFile('public', 'lost-found/gone.jpg'), 'status' => 'lost',
    ]);
    $conversation = Conversation::create(['type' => 'direct']);
    $conversation->users()->attach([$student->id, $other->id]);
    Message::create([
        'conversation_id' => $conversation->id, 'sender_id' => $student->id, 'body' => '',
        'image' => cpeFile('local', 'messages/gone.jpg'),
    ]);

    $this->actingAs($student)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');

    Storage::disk('public')->assertMissing(['avatars/gone.jpg', 'events/gone.jpg', 'lost-found/gone.jpg']);
    Storage::disk('local')->assertMissing(['posts-private/gone.jpg', 'messages/gone.jpg']);
    Storage::disk('public')->assertExists('posts/other.jpg');
    expect(Post::find($kept->id))->not->toBeNull();
});

test('files stay when the deletion is rolled back', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $event = Event::create([
        'creator_id' => $teacher->id, 'title' => 'Fair', 'cover' => cpeFile('public', 'events/safe.jpg'),
        'starts_at' => now()->addDay(), 'ends_at' => now()->addDays(2),
    ]);

    try {
        DB::transaction(function () use ($event) {
            $event->delete();
            throw new RuntimeException('Something failed after the delete.');
        });
    } catch (RuntimeException) {
        // expected
    }

    Storage::disk('public')->assertExists('events/safe.jpg');
});

test('the nightly sweep deletes old files nothing live uses, and nothing else', function () {
    $author = User::factory()->create(['avatar' => cpeFile('public', 'avatars/used.jpg')]);
    cpePostWithImage($author, cpeFile('public', 'posts/used.jpg'));
    $trashed = cpePostWithImage($author, cpeFile('public', 'posts/of-deleted-post.jpg'));
    Post::withoutEvents(fn () => $trashed->delete()); // deleted before files were cleaned up
    cpeFile('public', 'events/orphan.jpg');
    cpeFile('local', 'group-files/orphan.pdf');
    cpeFile('local', 'messages/brand-new.jpg');

    $old = now()->subDays(2)->getTimestamp();
    foreach (['avatars/used.jpg', 'posts/used.jpg', 'posts/of-deleted-post.jpg', 'events/orphan.jpg'] as $path) {
        touch(Storage::disk('public')->path($path), $old);
    }
    touch(Storage::disk('local')->path('group-files/orphan.pdf'), $old);

    $this->artisan('media:clean-orphans', ['--dry-run' => true])
        ->expectsOutputToContain('Would delete 3 unused files.')
        ->assertSuccessful();
    Storage::disk('public')->assertExists('events/orphan.jpg');

    $this->artisan('media:clean-orphans')->expectsOutputToContain('Deleted 3 unused files.')->assertSuccessful();

    Storage::disk('public')->assertExists(['avatars/used.jpg', 'posts/used.jpg']);
    Storage::disk('public')->assertMissing(['events/orphan.jpg', 'posts/of-deleted-post.jpg']);
    Storage::disk('local')->assertMissing('group-files/orphan.pdf');
    Storage::disk('local')->assertExists('messages/brand-new.jpg');
});

test('the nightly sweep runs with the rest of the clean-up', function () {
    config(['services.cron.secret' => 'secret']);

    $this->get('/cron/maintenance', ['Authorization' => 'Bearer secret'])
        ->assertOk()
        ->assertJsonPath('commands.media:clean-orphans', 'ok');
});

test('timed-out, too-many-tries and maintenance pages explain what happened and what to do', function () {
    Route::get('/_test/419', fn () => abort(419));
    Route::post('/_test/419', fn () => abort(419));
    Route::get('/_test/429', fn () => abort(429, '', ['Retry-After' => 120]));
    Route::get('/_test/429-short', fn () => abort(429, '', ['Retry-After' => 1]));
    Route::get('/_test/503', fn () => abort(503));

    $this->withHeader('referer', url('/lost-found'))->get('/_test/419')
        ->assertStatus(419)
        ->assertSee('<title>This page timed out · Hallway</title>', false)
        ->assertSeeText('The page was open for a long time')
        ->assertSee('href="'.url('/lost-found').'"', false)
        ->assertSee('Go back and try again');

    // Sent from a page at the same address as the form: going back there is right.
    $this->withHeader('referer', url('/_test/419'))->post('/_test/419')
        ->assertStatus(419)
        ->assertSee('href="'.url('/_test/419').'"', false);

    $this->get('/_test/429')
        ->assertStatus(429)
        ->assertSee('Slow down a little')
        ->assertSee('Please wait 2 minutes and try again.');
    $this->get('/_test/429-short')->assertSee('Please wait 1 second and try again.');

    $this->get('/_test/503')
        ->assertStatus(503)
        ->assertSee('Hallway is being updated')
        ->assertSee('Try again')
        ->assertDontSee('Return home');

    $this->get('/no-such-page')
        ->assertNotFound()
        ->assertSee('<title>Page not found · Hallway</title>', false)
        ->assertSee('<meta name="robots" content="noindex">', false);
});
