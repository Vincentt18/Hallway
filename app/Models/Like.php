<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Like extends Model
{
    use HasFactory;

    /**
     * The reactions someone can leave on a post, in the order they are offered. Likes made
     * before reactions existed were hearts, so "love" is the default.
     */
    public const REACTIONS = [
        'like' => ['emoji' => '👍', 'label' => 'Like'],
        'love' => ['emoji' => '❤️', 'label' => 'Love'],
        'haha' => ['emoji' => '😂', 'label' => 'Haha'],
        'wow' => ['emoji' => '😮', 'label' => 'Wow'],
    ];

    public const DEFAULT_REACTION = 'love';

    protected $fillable = ['user_id', 'likeable_id', 'likeable_type', 'reaction'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function likeable(): MorphTo
    {
        return $this->morphTo();
    }
}
