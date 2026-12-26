<?php

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Str;

function notificationFor(User $user, int $daysOld, bool $read): string
{
    $id = (string) Str::uuid();
    $user->notifications()->create([
        'id' => $id,
        'type' => 'App\Notifications\PostActivityNotification',
        'data' => ['message' => "{$daysOld} days old"],
        'read_at' => $read ? now()->subDays($daysOld) : null,
    ])->forceFill(['created_at' => now()->subDays($daysOld)])->save();

    return $id;
}

beforeEach(function () {
    $this->user = User::factory()->create(['status' => 'approved']);

    $this->keep = [
        notificationFor($this->user, 10, read: true),
        notificationFor($this->user, 100, read: false),
    ];
    $this->drop = [
        notificationFor($this->user, 100, read: true),
        notificationFor($this->user, 400, read: false),
    ];

    $this->recentLog = ActivityLog::create(['user_id' => $this->user->id, 'action' => 'recent']);
    $this->oldLog = ActivityLog::create(['user_id' => $this->user->id, 'action' => 'old']);
    $this->oldLog->forceFill(['created_at' => now()->subDays(400)])->save();
});

test('old notifications and activity logs are pruned, recent ones are kept', function () {
    $this->artisan('app:prune')
        ->expectsOutputToContain('Deleted 1 read notifications.')
        ->expectsOutputToContain('Deleted 1 old notifications.')
        ->expectsOutputToContain('Deleted 1 activity logs.')
        ->assertSuccessful();

    expect($this->user->notifications()->pluck('id')->sort()->values()->all())->toBe(collect($this->keep)->sort()->values()->all())
        ->and(ActivityLog::pluck('id')->all())->toBe([$this->recentLog->id]);
});

test('a dry run only counts', function () {
    $this->artisan('app:prune', ['--dry-run' => true])
        ->expectsOutputToContain('Would delete 1 read notifications.')
        ->assertSuccessful();

    expect($this->user->notifications()->count())->toBe(4)
        ->and(ActivityLog::count())->toBe(2);
});

test('the clean-up jobs are scheduled daily', function () {
    $commands = collect(app(Schedule::class)->events())
        ->map(fn ($event) => [$event->command, $event->expression]);

    foreach (['app:prune', 'auth:clear-resets', 'queue:prune-failed'] as $name) {
        $event = $commands->first(fn ($command) => str_contains((string) $command[0], $name));
        expect($event)->not->toBeNull("{$name} is not scheduled")
            ->and($event[1])->toMatch('/^\d+ \d+ \* \* \*$/');
    }
});
