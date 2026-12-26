<?php

namespace App\Models;

use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory;

    protected $fillable = ['conversation_id', 'sender_id', 'body', 'image', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id')->withDefault(User::deletedPlaceholder(...));
    }

    /** The heading shown above a day's messages: "Today", "Yesterday", "Mon, Dec 21" or "Dec 21, 2025". */
    public function chatDayLabel(): string
    {
        return match (true) {
            $this->created_at->isToday() => 'Today',
            $this->created_at->isYesterday() => 'Yesterday',
            $this->created_at->isCurrentYear() => $this->created_at->format('D, M j'),
            default => $this->created_at->format('M j, Y'),
        };
    }

    /**
     * What the chat page's script needs to draw this message.
     *
     * @return array<string, mixed>
     */
    public function toChatArray(): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'image_url' => $this->image ? route('messages.image', $this) : null,
            'sender_id' => $this->sender_id,
            'sender' => $this->sender->name,
            'created_at' => $this->created_at->diffForHumans(),
            'iso' => $this->created_at->toIso8601String(),
            'time' => $this->created_at->format('g:i A'),
            'day' => $this->created_at->toDateString(),
            'day_label' => $this->chatDayLabel(),
        ];
    }
}
