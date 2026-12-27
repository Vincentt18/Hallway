<?php

use App\Models\ActivityLog;
use App\Models\GroupMember;
use App\Models\LostFoundItem;
use App\Models\Poll;
use App\Models\Post;
use App\Models\SchoolGroup;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->poster = User::factory()->create(['name' => 'Poster Pia']);
    $this->other = User::factory()->create(['name' => 'Other Oli']);
    $this->admin = User::factory()->create(['role' => 'admin']);
});

function lfItem(User $owner, array $attributes = []): LostFoundItem
{
    return LostFoundItem::factory()->create(['user_id' => $owner->id, ...$attributes]);
}

/*
 * Page links
 */

test('every paged list links to its next page', function (string $list) {
    $url = match ($list) {
        'group posts' => (function () {
            $group = SchoolGroup::create(['owner_id' => $this->admin->id, 'name' => 'Big Club', 'type' => 'club']);
            GroupMember::create(['group_id' => $group->id, 'user_id' => $this->admin->id, 'role' => 'owner', 'status' => 'approved']);
            foreach (range(1, 11) as $i) {
                Post::create(['user_id' => $this->admin->id, 'group_id' => $group->id, 'body' => "Group post {$i}", 'visibility' => 'group']);
            }

            return route('groups.show', $group);
        })(),
        'lost and found' => (function () {
            LostFoundItem::factory()->count(13)->create(['user_id' => $this->poster->id, 'status' => 'lost']);

            return route('lost-found.index');
        })(),
        'admin posts' => (function () {
            foreach (range(1, 21) as $i) {
                Post::create(['user_id' => $this->poster->id, 'body' => "Post {$i}", 'visibility' => 'public']);
            }

            return route('admin.posts');
        })(),
        'polls' => (function () {
            foreach (range(1, 13) as $i) {
                Poll::create(['created_by' => $this->admin->id, 'question' => "Question {$i}?"]);
            }

            return route('polls.index');
        })(),
        'profile posts' => (function () {
            foreach (range(1, 11) as $i) {
                Post::create(['user_id' => $this->poster->id, 'body' => "Mine {$i}", 'visibility' => 'public']);
            }

            return route('profile.show', $this->poster);
        })(),
    };

    $this->actingAs($this->admin)->get($url)->assertOk()->assertSee('page=2', false);
})->with(['group posts', 'lost and found', 'admin posts', 'polls', 'profile posts']);

/*
 * Lost & found
 */

test('posting an item records where and when, with a sanitised photo', function () {
    $this->actingAs($this->poster)->post(route('lost-found.store'), [
        'status' => 'found', 'title' => 'Calculator', 'description' => 'Casio, name scratched off',
        'location' => 'Room 204', 'happened_on' => today()->subDay()->toDateString(),
        'photo' => UploadedFile::fake()->image('calc.jpg', 400, 300),
    ])->assertRedirect(route('lost-found.index', ['status' => 'found']));

    $item = LostFoundItem::firstOrFail();
    expect($item->happened_on->isYesterday())->toBeTrue()->and($item->photo)->not->toBeNull();
    Storage::disk('public')->assertExists($item->photo);

    $this->get(route('lost-found.index'))
        ->assertSee('Calculator')->assertSee('Room 204')->assertSee('Found yesterday')->assertSee('You ·', false);
});

test('a new post cannot start as claimed, or be dated in the future', function () {
    $this->actingAs($this->poster)->post(route('lost-found.store'), [
        'status' => 'claimed', 'title' => 'Keys', 'description' => 'Keys', 'happened_on' => today()->addDay()->toDateString(),
    ])->assertSessionHasErrors(['status', 'happened_on']);
});

test('the poster can mark an item as claimed and put it back', function () {
    $item = lfItem($this->poster, ['title' => 'Umbrella', 'status' => 'lost']);

    $this->actingAs($this->poster)->get(route('lost-found.index'))->assertSee('Mark as claimed');
    $this->patch(route('lost-found.status', $item), ['status' => 'claimed'])
        ->assertSessionHas('status', '"Umbrella" is marked as claimed. Thanks for closing the loop!');
    expect($item->fresh()->claimed_at)->not->toBeNull();

    // Claimed items leave "All" and move to their own tab.
    $this->get(route('lost-found.index'))->assertDontSee('data-lost-item="'.$item->id.'"', false);
    $this->get(route('lost-found.index', ['status' => 'claimed']))->assertSee('Umbrella')->assertSee('Back with its owner')->assertSee('Put back on the list');

    $this->patch(route('lost-found.status', $item), ['status' => 'found']);
    expect($item->fresh()->claimed_at)->toBeNull();
});

test('the tabs filter the list and show counts', function () {
    lfItem($this->poster, ['title' => 'Lost Hoodie', 'status' => 'lost']);
    lfItem($this->poster, ['title' => 'Found Keys', 'status' => 'found']);
    lfItem($this->poster, ['title' => 'Old Bottle', 'status' => 'claimed', 'claimed_at' => now()]);

    $this->actingAs($this->other)->get(route('lost-found.index'))
        ->assertSee('Lost Hoodie')->assertSee('Found Keys')->assertDontSee('Old Bottle')
        ->assertSeeInOrder(['All', '2', 'Lost', '1', 'Found', '1', 'Claimed', '1']);
    $this->get(route('lost-found.index', ['status' => 'found']))->assertSee('Found Keys')->assertDontSee('Lost Hoodie');
    $this->get(route('lost-found.index', ['status' => 'nonsense']))->assertOk()->assertSee('Lost Hoodie');
});

test('others can message the poster but cannot change the item', function () {
    $found = lfItem($this->poster, ['status' => 'found']);
    $lost = lfItem($this->poster, ['status' => 'lost']);

    $this->actingAs($this->other)->get(route('lost-found.index'))
        ->assertSee('This is mine')->assertSee('I found it')
        ->assertSee(route('messages.direct', $this->poster), false)
        ->assertDontSee('Mark as claimed')
        ->assertDontSee(route('lost-found.edit', $found));

    $this->patch(route('lost-found.status', $found), ['status' => 'claimed'])->assertForbidden();
    $this->get(route('lost-found.edit', $found))->assertForbidden();
    $this->patch(route('lost-found.update', $found), ['status' => 'claimed', 'title' => 'x', 'description' => 'x'])->assertForbidden();
    $this->delete(route('lost-found.destroy', $lost))->assertForbidden();
});

test('the poster can edit an item and replace or remove its photo', function () {
    $this->actingAs($this->poster)->post(route('lost-found.store'), [
        'status' => 'lost', 'title' => 'Hoodie', 'description' => 'Grey', 'photo' => UploadedFile::fake()->image('a.jpg'),
    ]);
    $item = LostFoundItem::firstOrFail();
    $first = $item->photo;

    $this->get(route('lost-found.edit', $item))->assertOk()
        ->assertSee('<title>Edit item · Hallway</title>', false)->assertSee('Remove the photo')->assertSee('Back with its owner');

    $this->patch(route('lost-found.update', $item), [
        'status' => 'lost', 'title' => 'Grey hoodie', 'description' => 'Grey, size M', 'photo' => UploadedFile::fake()->image('b.jpg'),
    ])->assertRedirect(route('lost-found.index', ['status' => 'lost']));
    $item->refresh();
    expect($item->title)->toBe('Grey hoodie')->and($item->photo)->not->toBe($first);
    Storage::disk('public')->assertMissing($first);

    $second = $item->photo;
    $this->patch(route('lost-found.update', $item), ['status' => 'claimed', 'title' => 'Grey hoodie', 'description' => 'Grey', 'remove_photo' => '1']);
    $item->refresh();
    expect($item->photo)->toBeNull()->and($item->claimed_at)->not->toBeNull();
    Storage::disk('public')->assertMissing($second);
});

test('deleting an item removes it and its photo, and an admin can delete anyone\'s', function () {
    Storage::disk('public')->put('lost-found/x.jpg', 'img');
    $item = lfItem($this->poster, ['title' => 'Wallet', 'photo' => 'lost-found/x.jpg']);

    $this->actingAs($this->admin)->delete(route('lost-found.destroy', $item))
        ->assertRedirect(route('lost-found.index'))->assertSessionHas('status', 'Deleted "Wallet".');

    expect(LostFoundItem::find($item->id))->toBeNull()
        ->and(LostFoundItem::withTrashed()->find($item->id)->photo)->toBeNull()
        ->and(ActivityLog::where('action', 'deleted_lost_found_item')->first()->metadata['title'])->toBe('Wallet');
    Storage::disk('public')->assertMissing('lost-found/x.jpg');
});

test('items from a deleted account stay listed without a message button', function () {
    $item = lfItem($this->poster, ['title' => 'Scarf', 'status' => 'found']);
    $this->poster->delete();

    $this->actingAs($this->other)->get(route('lost-found.index'))
        ->assertOk()->assertSee('Scarf')->assertSee('Deleted user')->assertDontSee('This is mine');
});
