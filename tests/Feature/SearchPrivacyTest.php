<?php

use App\Models\Friendship;
use App\Models\User;

test('search returns friends-only profiles only to accepted friends', function () {
    $viewer = User::factory()->create();
    $friend = User::factory()->create([
        'name' => 'Searchable Friend',
        'profile_privacy' => 'friends',
    ]);
    $stranger = User::factory()->create([
        'name' => 'Searchable Stranger',
        'profile_privacy' => 'friends',
    ]);
    Friendship::create([
        'requester_id' => $viewer->id,
        'addressee_id' => $friend->id,
        'status' => 'accepted',
    ]);

    $this->actingAs($viewer)
        ->get(route('search', ['q' => 'Searchable']))
        ->assertOk()
        ->assertViewHas('users', fn ($users) => $users->contains('id', $friend->id)
            && ! $users->contains('id', $stranger->id));
});
