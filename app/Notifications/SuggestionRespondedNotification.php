<?php

namespace App\Notifications;

use App\Models\Suggestion;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** Tells a student that an administrator replied to their suggestion. */
class SuggestionRespondedNotification extends Notification
{
    use Queueable;

    public function __construct(private Suggestion $suggestion) {}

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
            'type' => 'suggestion_response',
            'title' => 'Reply to your suggestion',
            'message' => '"'.Str::limit($this->suggestion->response, 120).'" See the full reply on the Suggestions page.',
            'suggestion_id' => $this->suggestion->id,
        ];
    }
}
