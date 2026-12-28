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

    /** @param string $what what was reported, such as "post", "event" or "group file" */
    /** @param  string|null  $reply  a message from the administrator, such as "We removed it." */
    public function __construct(private string $outcome, private string $what, private ?string $reply = null) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $what = (preg_match('/^[aeiou]/i', $this->what) ? 'an ' : 'a ').$this->what;

        return [
            'type' => 'report_outcome',
            'outcome' => $this->outcome,
            'title' => 'Your report was reviewed',
            'message' => match (true) {
                $this->reply !== null => "Thanks for reporting {$what}. {$this->reply}",
                $this->outcome === 'resolved' => "Thanks for reporting {$what}. A school administrator looked into it and took action.",
                default => "Thanks for reporting {$what}. A school administrator reviewed it and found it doesn't break the school rules. If it keeps happening, you can report it again or block the person.",
            },
        ];
    }
}
