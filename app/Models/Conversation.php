<?php

namespace App\Models;

use Database\Factories\ConversationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    /** @use HasFactory<ConversationFactory> */
    use HasFactory;

    protected $fillable = ['title', 'type'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'conversation_user')
            ->withPivot(['last_read_at'])
            ->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * The name shown for this conversation to the given viewer. A direct chat whose other
     * person has been deleted reads "Deleted user" (deleted users drop out of users()).
     */
    public function displayNameFor(User $viewer): string
    {
        $other = $this->users->firstWhere('id', '!=', $viewer->id);

        return $other?->name
            ?? ($this->isDirect() ? 'Deleted user' : ($this->title ?? 'Group chat'));
    }

    /** The other person in a direct chat, or null for group chats and deleted accounts. */
    public function otherParticipant(User $viewer): ?User
    {
        return $this->isDirect() ? $this->users->firstWhere('id', '!=', $viewer->id) : null;
    }

    /** A direct chat with nobody left to talk to, because the other person was deleted. */
    public function isClosedFor(User $viewer): bool
    {
        return $this->isDirect() && ! $this->users->contains(fn (User $user) => $user->id !== $viewer->id);
    }

    public function isDirect(): bool
    {
        return $this->type === 'direct';
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }
}
