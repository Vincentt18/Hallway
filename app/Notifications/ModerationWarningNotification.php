<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ModerationWarningNotification extends Notification
{
    use Queueable;

    public function __construct(private string $reason) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'warning',
            'title' => 'Moderation warning',
            'message' => 'A moderator reviewed reported content: '.$this->reason,
        ];
    }
}
