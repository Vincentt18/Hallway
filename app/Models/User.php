<?php

namespace App\Models;

use App\Support\Blocks;
use App\Support\MailBudget;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'student_id',
        'role',
        'status',
        'grade',
        'section',
        'avatar',
        'cover',
        'bio',
        'profile_privacy',
        'message_privacy',
        'last_seen_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_active_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function sentFriendRequests(): HasMany
    {
        return $this->hasMany(Friendship::class, 'requester_id');
    }

    public function receivedFriendRequests(): HasMany
    {
        return $this->hasMany(Friendship::class, 'addressee_id');
    }

    public function suggestions(): HasMany
    {
        return $this->hasMany(Suggestion::class);
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(SchoolGroup::class, 'group_members', 'user_id', 'group_id')
            ->withPivot(['role', 'status'])
            ->withTimestamps();
    }

    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class, 'conversation_user')
            ->withPivot(['last_read_at'])
            ->withTimestamps();
    }

    /**
     * Stand-in returned by relations whose user was deleted by an admin (soft-deleted), so
     * their posts, comments and messages still render as "Deleted user" instead of crashing.
     * Used via ->withDefault(User::deletedPlaceholder(...)). It is never saved.
     */
    public static function deletedPlaceholder(self $placeholder): self
    {
        $placeholder->name = 'Deleted user';

        return $placeholder;
    }

    /**
     * Up to two initials for avatars: the first and last word of the name, skipping titles
     * such as "Mrs." and suffixes such as "Jr" or "PhD".
     */
    public function initials(): string
    {
        $words = collect(preg_split('/\s+/u', trim((string) $this->name), -1, PREG_SPLIT_NO_EMPTY))
            ->reject(fn (string $word) => str_ends_with($word, '.')
                || in_array(strtolower($word), ['jr', 'sr', 'ii', 'iii', 'iv', 'phd', 'md', 'dds', 'dvm'], true))
            ->values();

        if ($words->isEmpty()) {
            return '?';
        }
        $first = mb_substr($words->first(), 0, 1);
        $last = $words->count() > 1 ? mb_substr($words->last(), 0, 1) : '';

        return mb_strtoupper($first.$last);
    }

    /** True for the "Deleted user" stand-in: never link to it, notify it or act on it. */
    public function isDeletedPlaceholder(): bool
    {
        return ! $this->exists;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    /** Whether $sender may start or continue a direct chat with this user. */
    public function canBeMessagedBy(User $sender): bool
    {
        return match (true) {
            $sender->id === $this->id, $this->message_privacy === 'none' => false,
            Blocks::between($this, $sender) => false,
            $this->message_privacy === 'friends' => $this->isFriendOf($sender),
            default => true,
        };
    }

    /** Posts this user bookmarked, newest first on the Saved page. */
    public function savedPosts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'saved_posts')->withTimestamps();
    }

    /** People this user has blocked (newest first in Settings). */
    public function blockedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_blocks', 'blocker_id', 'blocked_id')->withTimestamps();
    }

    public function hasBlocked(User $other): bool
    {
        return $this->blockedUsers()->whereKey($other->id)->exists();
    }

    /** Ids of everyone this user is friends with. */
    public function friendIds(): Collection
    {
        return Friendship::where('status', 'accepted')
            ->where(fn ($query) => $query->where('requester_id', $this->id)->orWhere('addressee_id', $this->id))
            ->get(['requester_id', 'addressee_id'])
            ->map(fn (Friendship $friendship) => $friendship->requester_id === $this->id ? $friendship->addressee_id : $friendship->requester_id)
            ->toBase();
    }

    public function isFriendOf(User $other): bool
    {
        if ($this->id === $other->id) {
            return true;
        }

        return Friendship::where('status', 'accepted')
            ->where(function ($query) use ($other) {
                $query->where(function ($query) use ($other) {
                    $query->where('requester_id', $this->id)
                        ->where('addressee_id', $other->id);
                })->orWhere(function ($query) use ($other) {
                    $query->where('requester_id', $other->id)
                        ->where('addressee_id', $this->id);
                });
            })
            ->exists();
    }

    /** The friendship row between this user and $other, whichever of them sent it. */
    public function friendshipWith(User $other): ?Friendship
    {
        return Friendship::where(fn ($query) => $query
            ->where(fn ($query) => $query->where('requester_id', $this->id)->where('addressee_id', $other->id))
            ->orWhere(fn ($query) => $query->where('requester_id', $other->id)->where('addressee_id', $this->id)))
            ->first();
    }

    /**
     * Where this user stands with $other, as this user should see it:
     * self, friends, requested (sent, waiting), incoming (theirs, waiting) or none.
     *
     * A declined request still looks "requested" to whoever sent it, so nobody is told
     * they were turned down; the person who declined sees "none" and may send their own.
     */
    public function friendStatusWith(User $other): string
    {
        return $this->id === $other->id ? 'self' : $this->friendStatusFrom($other, $this->friendshipWith($other));
    }

    /** As friendStatusWith(), from a friendship row already loaded (null when there is none). */
    public function friendStatusFrom(User $other, ?Friendship $friendship): string
    {
        if ($this->id === $other->id) {
            return 'self';
        }

        return match (true) {
            $friendship === null => 'none',
            $friendship->status === 'accepted' => 'friends',
            $friendship->requester_id === $this->id => 'requested',
            $friendship->status === 'pending' => 'incoming',
            default => 'none',
        };
    }

    /**
     * Sends the verification email, unless today's email allowance is used up or the email
     * service refuses it. Signing up and "Resend" then still work, and the verify page says
     * what happened (session "verification_email": sent, deferred or failed).
     */
    /** With email verification turned off (a host that can't send email), everyone counts as verified. */
    public function hasVerifiedEmail(): bool
    {
        return ! config('hosting.verify_email') || ! is_null($this->email_verified_at);
    }

    public function sendEmailVerificationNotification(): void
    {
        if (! config('hosting.verify_email')) {
            return;
        }
        $result = $this->trySendingVerificationEmail();
        if (app()->bound('session') && app('session')->isStarted()) {
            session()->put('verification_email', $result);
        }
    }

    /** @return 'sent'|'deferred'|'failed' */
    public function trySendingVerificationEmail(): string
    {
        if (MailBudget::exhausted()) {
            return 'deferred';
        }

        try {
            $this->notify(new VerifyEmail);
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return 'failed';
        }

        return 'sent';
    }
}
