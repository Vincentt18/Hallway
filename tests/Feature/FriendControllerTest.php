<?php

use App\Models\User;

test('friends page renders when the user has no friendships', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/friends')
        ->assertOk()
        ->assertViewHas('friends', fn ($friends) => $friends->isEmpty());
});
