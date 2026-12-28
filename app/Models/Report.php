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

    protected $fillable = ['reporter_id', 'reportable_id', 'reportable_type', 'reason', 'details', 'response', 'status', 'reviewed_by'];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id')->withDefault(User::deletedPlaceholder(...));
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withDefault(User::deletedPlaceholder(...));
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
     * sender, a post's or comment's author, whoever posted a Lost & found item, created an
     * event, owns a group or shared a file.
     */
    public function contentOwner(): ?User
    {
        $content = $this->reportable;

        $owner = match (true) {
            $content === null => null,
            $content instanceof User => $content,
            $content instanceof Message => $content->sender,
            $content instanceof LostFoundItem => $content->user,
            $content instanceof Event => $content->creator,
            $content instanceof SchoolGroup => $content->owner,
            $content instanceof GroupFile => $content->uploader,
            default => $content->author ?? null,
        };

        // A deleted owner comes back as the "Deleted user" placeholder: there is nobody to act on.
        return $owner && ! $owner->isDeletedPlaceholder() ? $owner : null;
    }
}
