<?php

namespace App\Notifications;

use App\Models\Like;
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
    /** @param  string|null  $reaction  for a like: which reaction (see Like::REACTIONS) */
    public function __construct(private User $actor, private Post $post, private string $activity, private ?string $reaction = null)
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
        $emoji = Like::REACTIONS[$this->reaction ?? '']['emoji'] ?? null;

        return [
            'type' => $this->activity,
            'title' => $this->activity === 'like' ? 'New reaction' : 'New comment',
            'message' => $this->actor->name.' '.match (true) {
                $this->activity !== 'like' => 'commented on',
                $emoji !== null => 'reacted '.$emoji.' to',
                default => 'liked',
            }.' your post.',
            'post_id' => $this->post->id,
            'actor_id' => $this->actor->id,
        ];
    }
}
