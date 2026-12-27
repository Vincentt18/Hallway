<?php

namespace App\Notifications;

use App\Models\LostFoundItem;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** Someone posted a found item that might be the thing this person lost. */
class LostFoundMatchNotification extends Notification
{
    use Queueable;

    public function __construct(private LostFoundItem $found, private LostFoundItem $lost) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $where = $this->found->location ? ' ('.Str::limit($this->found->location, 60).')' : '';

        return [
            'type' => 'lost_found_match',
            'item_id' => $this->found->id,
            'lost_item_id' => $this->lost->id,
            'title' => 'Someone found something like your lost item',
            'message' => '"'.Str::limit($this->found->title, 80).'" was just posted as found'.$where
                .'. Could it be your "'.Str::limit($this->lost->title, 80).'"?',
        ];
    }
}
