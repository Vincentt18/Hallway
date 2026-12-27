<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Blocking. A block works both ways: the two people stop seeing each other's posts,
 * comments and profiles, and can't message each other or send friend requests, whoever
 * blocked whom. The blocked person isn't told.
 *
 * The ids are looked up once per request, since many places ask.
 */
class Blocks
{
    /** @return list<int> Everyone this user has blocked or been blocked by. */
    public static function idsFor(User $user): array
    {
        $key = 'blocks.ids.'.$user->id;
        $cached = request()->attributes->get($key);
        if ($cached !== null) {
            return $cached;
        }

        $ids = DB::table('user_blocks')
            ->where('blocker_id', $user->id)->pluck('blocked_id')
            ->merge(DB::table('user_blocks')->where('blocked_id', $user->id)->pluck('blocker_id'))
            ->map(fn ($id) => (int) $id)->unique()->values()->all();
        request()->attributes->set($key, $ids);

        return $ids;
    }

    /** Whether either of the two has blocked the other. */
    public static function between(User $a, User $b): bool
    {
        return in_array($b->id, self::idsFor($a), true);
    }

    public static function forget(User ...$users): void
    {
        foreach ($users as $user) {
            request()->attributes->remove('blocks.ids.'.$user->id);
        }
    }

    /** Teachers and administrators can't be blocked: school announcements must reach everyone. */
    public static function canBlock(User $blocker, User $target): bool
    {
        return $blocker->id !== $target->id && ! in_array($target->role, ['teacher', 'admin'], true);
    }
}
