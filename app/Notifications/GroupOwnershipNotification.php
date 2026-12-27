<?php

namespace App\Notifications;

use App\Models\SchoolGroup;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Sent to the new owner of a group. */
class GroupOwnershipNotification extends Notification
{
    use Queueable;

    /** $from is the person who handed it over, or null when the previous owner's account was deleted. */
    public function __construct(private SchoolGroup $group, private ?string $from) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'group_owner',
            'title' => 'You now own a group',
            'message' => $this->from
                ? "{$this->from} made you the owner of \"{$this->group->name}\"."
                : "You're now the owner of \"{$this->group->name}\" because its previous owner's account was deleted.",
            'group_id' => $this->group->id,
        ];
    }
}
