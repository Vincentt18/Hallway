<?php

namespace App\Notifications;

use App\Models\TutoringPost;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** "Someone can help with Math" / "Someone needs help with Math": a match for your tutoring post. */
class TutoringMatchNotification extends Notification
{
    use Queueable;

    public function __construct(private TutoringPost $post) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $name = $this->post->author->name;

        return [
            'type' => 'tutoring_match',
            'title' => 'Tutoring match',
            'message' => $this->post->isOffer()
                ? $name.' can help with '.$this->post->subject.'. Send them a message!'
                : $name.' needs help with '.$this->post->subject.', and you offered to help.',
            'tutoring_post_id' => $this->post->id,
            'subject' => $this->post->subject,
        ];
    }
}
