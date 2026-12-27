<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Tells the person who reported something that it was reviewed. It never says what was done
 * or to whom: only whether the school acted on it.
 */
class ReportOutcomeNotification extends Notification
{
    use Queueable;

    /** @param string $what "post", "comment", "message" or "profile" */
    public function __construct(private string $outcome, private string $what) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'report_outcome',
            'outcome' => $this->outcome,
            'title' => 'Your report was reviewed',
            'message' => $this->outcome === 'resolved'
                ? "Thanks for reporting a {$this->what}. A school administrator looked into it and took action."
                : "Thanks for reporting a {$this->what}. A school administrator reviewed it and found it doesn't break the school rules. If it keeps happening, you can report it again or block the person.",
        ];
    }
}
