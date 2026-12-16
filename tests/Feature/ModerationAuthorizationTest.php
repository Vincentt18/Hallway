<?php

use App\Models\Report;
use App\Models\User;

test('admins cannot suspend or ban themselves through report actions', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $report = Report::create([
        'reporter_id' => User::factory()->create()->id,
        'reportable_id' => $admin->id,
        'reportable_type' => User::class,
        'reason' => 'test',
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.reports.update', $report), [
            'status' => 'resolved',
            'action' => 'ban',
        ])
        ->assertUnprocessable();

    expect($admin->fresh()->status)->toBe('approved')
        ->and($report->fresh()->status)->toBe('open');
});
