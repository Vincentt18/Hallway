<?php

namespace App\Notifications;

use App\Models\Question;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Tells the asker their teacher answered. */
class QuestionAnsweredNotification extends Notification
{
    use Queueable;

    public function __construct(private Question $question) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'question_answered',
            'title' => 'Your question was answered',
            'message' => $this->question->teacher->name.' answered: “'.mb_strimwidth($this->question->body, 0, 80, '…').'”',
            'question_id' => $this->question->id,
        ];
    }
}
