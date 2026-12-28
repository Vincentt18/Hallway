<?php

namespace App\Notifications;

use App\Models\Question;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Tells a teacher someone asked them a question. Never names an anonymous asker. */
class QuestionAskedNotification extends Notification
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
            'type' => 'question_asked',
            'title' => 'New question',
            'message' => ($this->question->is_anonymous ? 'A student' : $this->question->author->name)
                .' asked you: “'.mb_strimwidth($this->question->body, 0, 80, '…').'”',
            'question_id' => $this->question->id,
        ];
    }
}
