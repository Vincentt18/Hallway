<?php

use App\Models\ActivityLog;
use App\Models\Suggestion;
use App\Models\User;

test('suggestion form explains that administrators can see the sender', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('suggestions.index'))
        ->assertOk()
        ->assertSee('Administrators can see who submitted a suggestion.')
        ->assertDontSee('Submit anonymously');
});

test('suggestions retain their submitter without logging a duplicate traceable id', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('suggestions.store'), ['body' => 'Please add more study spaces.'])
        ->assertRedirect();

    $suggestion = Suggestion::firstOrFail();
    $log = ActivityLog::where('action', 'suggestion_submitted')->firstOrFail();

    expect($suggestion->user_id)->toBe($user->id)
        ->and($log->metadata)->toBeNull();
});
