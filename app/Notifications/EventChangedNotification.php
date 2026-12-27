<?php

namespace App\Notifications;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Tells people who said they're going (or interested) that an event moved or was cancelled.
 * The details are copied into the notification, so it still reads correctly after a cancelled
 * event is gone.
 */
class EventChangedNotification extends Notification
{
    use Queueable;

    /** @param  'updated'|'cancelled'  $change */
    public function __construct(private Event $event, private string $change) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $when = $this->event->starts_at->format('D, M j \a\t g:i A');
        $where = $this->event->location ? ' at '.$this->event->location : '';

        return [
            'type' => 'event_'.$this->change,
            'title' => $this->change === 'cancelled' ? 'Event cancelled' : 'Event changed',
            'message' => $this->change === 'cancelled'
                ? "\"{$this->event->title}\" on {$when} has been cancelled."
                : "\"{$this->event->title}\" is now on {$when}{$where}.",
            'event_id' => $this->event->id,
        ];
    }
}
