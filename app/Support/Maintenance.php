<?php

namespace App\Support;

/**
 * The nightly clean-up. On a normal server the scheduler (routes/console.php) runs these
 * through cron; on Vercel a Vercel Cron job calls the /cron/maintenance route instead.
 */
class Maintenance
{
    /**
     * Each Artisan command, its arguments and the time it runs at on a normal server.
     *
     * @var array<string, array{0: array<string, mixed>, 1: string, 2: string}>
     */
    public const COMMANDS = [
        'app:prune' => [[], '03:00', 'Old notifications and activity logs'],
        'auth:clear-resets' => [[], '03:10', 'Expired password reset links'],
        'queue:prune-failed' => [['--hours' => 720], '03:20', 'Failed background jobs older than 30 days'],
        'media:clean-orphans' => [[], '03:30', 'Uploaded files that no longer belong to anything'],
        'events:remind' => [[], '07:00', "Reminders for tomorrow's events"],
    ];
}
