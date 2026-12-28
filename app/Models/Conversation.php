<?php

namespace App\Models;

use Database\Factories\ConversationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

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

    /**
     * "Seen 2:41 PM" (direct chat) or "Seen by 3" / "Seen by everyone" (group), shown under the
     * viewer's own last message once the others have opened the chat after it was sent.
     * Null when the last message isn't the viewer's, or nobody has seen it yet.
     */
    public function seenLabelFor(User $viewer): ?string
    {
        $last = $this->messages()->latest('id')->first();
        if (! $last || $last->sender_id !== $viewer->id) {
            return null;
        }
        $others = $this->users()->where('users.id', '!=', $viewer->id)->get();
        $seenAt = $others
            ->map(fn (User $user) => $user->pivot->last_read_at ? Carbon::parse($user->pivot->last_read_at) : null)
            // Strictly after: opened in the same second could still be just before it arrived.
            ->filter(fn (?Carbon $readAt) => $readAt?->gt($last->created_at));
        if ($seenAt->isEmpty()) {
            return null;
        }
        if ($this->isDirect()) {
            $at = $seenAt->max();

            return 'Seen '.($at->isToday() ? $at->format('g:i A') : $at->format('M j'));
        }

        return $seenAt->count() === $others->count() ? 'Seen by everyone' : 'Seen by '.$seenAt->count();
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }
}
