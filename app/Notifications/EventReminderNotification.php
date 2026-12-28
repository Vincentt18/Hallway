<?php

namespace App\Notifications;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** The day before (or the morning of) an event someone said they're going to. */
class EventReminderNotification extends Notification
{
    use Queueable;

    public function __construct(private Event $event) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $day = match (true) {
            $this->event->starts_at->isToday() => 'today',
            $this->event->starts_at->isTomorrow() => 'tomorrow',
            default => 'on '.$this->event->starts_at->format('l, M j'),
        };
        $where = $this->event->location ? ' at '.$this->event->location : '';

        return [
            'type' => 'event_reminder',
            'title' => 'Reminder: '.$this->event->title,
            'message' => "\"{$this->event->title}\" is {$day} at {$this->event->starts_at->format('g:i A')}{$where}. You said you're going.",
            'event_id' => $this->event->id,
        ];
    }
}
