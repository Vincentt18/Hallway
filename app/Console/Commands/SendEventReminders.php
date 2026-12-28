<?php

namespace App\Console\Commands;

use App\Models\EventRsvp;
use App\Notifications\EventReminderNotification;
use Illuminate\Console\Command;

/**
 * Reminds everyone going to an event that starts between now and the end of tomorrow, once
 * each. Runs with the daily maintenance (App\Support\Maintenance), so on every host.
 */
class SendEventReminders extends Command
{
    protected $signature = 'events:remind';

    protected $description = "Remind people about tomorrow's events they're going to";

    public function handle(): int
    {
        $sent = 0;
        EventRsvp::query()
            ->where('status', 'going')
            ->whereNull('reminded_at')
            ->whereHas('event', fn ($events) => $events->whereBetween('starts_at', [now(), now()->addDay()->endOfDay()]))
            ->whereHas('user', fn ($users) => $users->where('status', 'approved'))
            ->with(['event', 'user'])
            ->chunkById(200, function ($rsvps) use (&$sent) {
                foreach ($rsvps as $rsvp) {
                    $rsvp->user->notify(new EventReminderNotification($rsvp->event));
                    $rsvp->forceFill(['reminded_at' => now()])->saveQuietly();
                    $sent++;
                }
            });

        $this->info("Sent {$sent} event ".($sent === 1 ? 'reminder' : 'reminders').'.');

        return self::SUCCESS;
    }
}
