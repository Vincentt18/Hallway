<?php

namespace App\View\Composers;

use App\Models\ContentFlag;
use App\Models\Message;
use App\Models\Question;
use App\Models\Report;
use App\Models\Suggestion;
use App\Models\User;
use Illuminate\View\View;

/**
 * The one list of sections shown in the desktop sidebar, the phone menu and the phone
 * bottom bar, with the counts shown as badges.
 */
class NavigationComposer
{
    public function compose(View $view): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        $view->with('navigation', $this->build($user));
    }

    /** @return array<string, mixed> */
    private function build(User $user): array
    {
        $counts = self::counts($user);
        // $key names the count (see counts()) so resources/js/badges.js can keep it up to date.
        $item = fn (string $label, string $icon, string $route, string $active, ?string $key = null) => [
            'label' => $label,
            'icon' => $icon,
            'url' => route($route),
            'active' => request()->routeIs($active),
            'badge' => $key ? ($counts[$key] ?: null) : null,
            'key' => $key,
        ];

        $sections = [
            'Main' => [
                $item('Home', 'home', 'dashboard', 'dashboard'),
                $item('Messages', 'messages', 'messages.index', 'messages.*', 'messages'),
                $item('Groups', 'groups', 'groups.index', 'groups.*'),
                $item('Events', 'events', 'events.index', 'events.*'),
                $item('Friends', 'friends', 'friends.index', 'friends.*'),
                $item('Saved', 'bookmark', 'saved.index', 'saved.*'),
            ],
            'School life' => [
                // Teachers see how many questions are waiting for their answer.
                $item('Ask a teacher', 'question', 'questions.index', 'questions.*', $user->isTeacher() ? 'questions' : null),
                $item('Tutoring', 'tutoring', 'tutoring.index', 'tutoring.*'),
                $item('Clubs', 'star', 'clubs.index', 'clubs.*'),
                $item('Polls', 'polls', 'polls.index', 'polls.*'),
                $item('Lost & Found', 'lost-found', 'lost-found.index', 'lost-found.*'),
                $item('Suggestions', 'suggestions', 'suggestions.index', 'suggestions.*'),
            ],
        ];

        if ($user->isAdmin()) {
            $sections['Admin'] = [
                $item('Overview', 'dashboard', 'admin.dashboard', 'admin.dashboard'),
                $item('Users', 'users', 'admin.users', 'admin.users', 'admin-users'),
                $item('Reports', 'reports', 'admin.reports', 'admin.reports', 'admin-reports'),
                $item('Review queue', 'review', 'admin.flags', 'admin.flags', 'admin-flags'),
                $item('Suggestions', 'suggestions', 'admin.suggestions', 'admin.suggestions', 'admin-suggestions'),
                $item('Posts', 'posts', 'admin.posts', 'admin.posts'),
                $item('Groups', 'groups', 'admin.groups', 'admin.groups'),
                $item('Events', 'events', 'admin.events', 'admin.events'),
                $item('Banned words', 'banned', 'admin.banned-words', 'admin.banned-words'),
                $item('Activity log', 'activity', 'admin.activity-logs', 'admin.activity-logs'),
                $item('Settings', 'settings', 'admin.settings', 'admin.settings'),
            ];
        }

        $messages = $sections['Main'][1];

        return [
            'sections' => $sections,
            // Phone bottom bar: the three most used places, plus "Menu" for everything else.
            'bar' => [
                'home' => $sections['Main'][0],
                'groups' => $sections['Main'][2],
                'messages' => $messages,
            ],
            'menuActive' => ! request()->routeIs('dashboard', 'groups.*', 'messages.*'),
            'adminBadge' => $counts['admin-total'],
            'counts' => $counts,
        ];
    }

    /**
     * Every badge count for this user, by key. Used for the page and by the /badges endpoint
     * that keeps them current while a page stays open.
     *
     * @return array<string, int>
     */
    public static function counts(User $user): array
    {
        $counts = [
            'messages' => self::unreadConversations($user),
            'notifications' => $user->unreadNotifications()->count(),
            'admin-users' => 0,
            'admin-reports' => 0,
            'admin-flags' => 0,
            'admin-suggestions' => 0,
            'questions' => $user->isTeacher()
                ? Question::where('teacher_id', $user->id)->whereNull('answered_at')->count()
                : 0,
        ];
        if ($user->isAdmin()) {
            $counts['admin-users'] = User::where('status', 'pending')->count();
            $counts['admin-reports'] = Report::where('status', 'open')->count();
            $counts['admin-flags'] = ContentFlag::where('status', 'open')->count();
            $counts['admin-suggestions'] = Suggestion::where('status', 'new')->count();
        }
        $counts['admin-total'] = $counts['admin-users'] + $counts['admin-reports'] + $counts['admin-flags'] + $counts['admin-suggestions'];

        return $counts;
    }

    /** Conversations with at least one message the user hasn't read yet. */
    private static function unreadConversations(User $user): int
    {
        return Message::query()
            ->join('conversation_user', function ($join) use ($user) {
                $join->on('conversation_user.conversation_id', '=', 'messages.conversation_id')
                    ->where('conversation_user.user_id', $user->id);
            })
            ->where('messages.sender_id', '!=', $user->id)
            ->where(fn ($query) => $query
                ->whereNull('conversation_user.last_read_at')
                ->orWhereColumn('messages.created_at', '>', 'conversation_user.last_read_at'))
            ->distinct()
            ->count('messages.conversation_id');
    }
}
