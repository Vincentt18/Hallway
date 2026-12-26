<?php

namespace App\Models;

use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    protected $fillable = ['reporter_id', 'reportable_id', 'reportable_type', 'reason', 'details', 'status', 'reviewed_by'];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Includes soft-deleted posts, comments and users, so moderators can still see
     * what was reported and act on its author after the content is gone.
     */
    public function reportable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    /**
     * The person responsible for the reported content: the user themselves, a message's
     * sender, or a post's or comment's author.
     */
    public function contentOwner(): ?User
    {
        $content = $this->reportable;

        return match (true) {
            $content === null => null,
            $content instanceof User => $content,
            $content instanceof Message => $content->sender,
            default => $content->author ?? null,
        };
    }
}
