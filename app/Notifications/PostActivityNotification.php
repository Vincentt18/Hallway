<?php

namespace App\Notifications;

use App\Models\Post;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PostActivityNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(private User $actor, private Post $post, private string $activity)
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->activity,
            'title' => $this->activity === 'like' ? 'New like' : 'New comment',
            'message' => $this->actor->name.' '.($this->activity === 'like' ? 'liked' : 'commented on').' your post.',
            'post_id' => $this->post->id,
            'actor_id' => $this->actor->id,
        ];
    }
}
