<?php

namespace App\Support;

use App\Models\Event;
use App\Models\LostFoundItem;
use App\Models\Post;
use App\Models\Question;
use App\Models\SchoolGroup;
use App\Models\TutoringPost;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Where a notification takes you, and how it looks in the list. Worked out from what each
 * notification already stores (its type and the id of the post or event), so notifications
 * sent before this existed get links too.
 */
class NotificationLink
{
    /** The icon (see components/icon.blade.php) for each kind of notification. */
    private const ICONS = [
        'like' => 'heart',
        'comment' => 'comment',
        'friend_request' => 'friends',
        'event_updated' => 'events',
        'event_cancelled' => 'events',
        'event_reminder' => 'events',
        'group_deleted' => 'groups',
        'group_owner' => 'groups',
        'suggestion_response' => 'suggestions',
        'warning' => 'reports',
        'report_outcome' => 'reports',
        'lost_found_match' => 'lost-found',
        'question_asked' => 'question',
        'question_answered' => 'question',
        'tutoring_match' => 'tutoring',
    ];

    public static function icon(DatabaseNotification $notification): string
    {
        return self::ICONS[data_get($notification->data, 'type')] ?? 'bell';
    }

    /** The page this notification is about, or null when there is none. */
    public static function target(DatabaseNotification $notification): ?string
    {
        $data = $notification->data;

        return match (data_get($data, 'type')) {
            'like' => data_get($data, 'post_id') ? route('posts.show', data_get($data, 'post_id')) : null,
            'comment' => data_get($data, 'post_id') ? route('posts.show', data_get($data, 'post_id')).'#comments' : null,
            'friend_request' => route('friends.index'),
            'event_updated', 'event_reminder' => data_get($data, 'event_id') ? route('events.show', data_get($data, 'event_id')) : null,
            'event_cancelled' => route('events.index'),
            'group_deleted' => route('groups.index'),
            'group_owner' => data_get($data, 'group_id') ? route('groups.show', data_get($data, 'group_id')) : null,
            'suggestion_response' => route('suggestions.index'),
            'warning' => route('terms'),
            'lost_found_match' => route('lost-found.index', ['status' => 'found']).'#item-'.data_get($data, 'item_id'),
            'question_asked', 'question_answered' => route('questions.index').'#question-'.data_get($data, 'question_id'),
            'tutoring_match' => route('tutoring.index'),
            default => null,
        };
    }

    /**
     * Why the target can't be opened any more (it was deleted, or the viewer can no longer
     * see it), or null when it's fine. Checked when the notification is opened.
     */
    public static function unavailable(DatabaseNotification $notification, User $viewer): ?string
    {
        $data = $notification->data;

        return match (data_get($data, 'type')) {
            'like', 'comment' => Post::visibleTo($viewer)->whereKey(data_get($data, 'post_id'))->exists()
                ? null
                : 'That post is no longer available.',
            'event_updated', 'event_reminder' => Event::whereKey(data_get($data, 'event_id'))->exists()
                ? null
                : 'That event has been cancelled or removed.',
            'group_owner' => SchoolGroup::whereKey(data_get($data, 'group_id'))->exists()
                ? null
                : 'That group has been deleted.',
            'lost_found_match' => LostFoundItem::whereKey(data_get($data, 'item_id'))->where('status', 'found')->exists()
                ? null
                : 'That item has already been claimed or removed.',
            'question_asked', 'question_answered' => Question::visibleTo($viewer)->whereKey(data_get($data, 'question_id'))->exists()
                ? null
                : 'That question has been removed.',
            'tutoring_match' => TutoringPost::open()->whereKey(data_get($data, 'tutoring_post_id'))->exists()
                ? null
                : 'That tutoring post has been closed or removed.',
            default => null,
        };
    }
}
