<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Tells a group's members that it was deleted, so it doesn't just vanish from their list. */
class GroupDeletedNotification extends Notification
{
    use Queueable;

    public function __construct(private string $groupName) {}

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
        return [
            'type' => 'group_deleted',
            'title' => 'Group deleted',
            'message' => "The group \"{$this->groupName}\" has been deleted, along with its posts and files.",
        ];
    }
}
