<?php

use App\Models\User;

test('suspended users are logged out and shown the restricted account page', function () {
    $user = User::factory()->create(['status' => 'suspended']);

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertRedirect(route('account.restricted'));

    $this->assertGuest();
});

test('banned users cannot browse another profile', function () {
    $user = User::factory()->create(['status' => 'banned']);
    $other = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile.show', $other))
        ->assertRedirect(route('account.restricted'));

    $this->assertGuest();
});

test('pending users can see the pending page but cannot browse profiles', function () {
    $user = User::factory()->create(['status' => 'pending']);

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertRedirect(route('account.pending'));

    $this->get(route('account.pending'))->assertOk();
    $this->assertAuthenticatedAs($user);
});

test('unverified users are redirected from the friends page', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('friends.index'))
        ->assertRedirect(route('verification.notice'));
});
