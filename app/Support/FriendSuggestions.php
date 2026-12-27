<?php

namespace App\Support;

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * "People you may know": friends of friends first, then classmates in the same section or
 * grade. Never people who chose "Only me", and never anyone the user already has a
 * friendship row with (friends, pending or declined requests either way). Students are only
 * offered other students: teachers and administrators can still be found by name.
 */
class FriendSuggestions
{
    /** Suggestions for the side of the home page. */
    public static function for(User $user, int $take = 3): Collection
    {
        $rows = Friendship::where(fn ($q) => $q->where('requester_id', $user->id)->orWhere('addressee_id', $user->id))
            ->get(['requester_id', 'addressee_id', 'status']);
        $other = fn (Friendship $f) => $f->requester_id === $user->id ? $f->addressee_id : $f->requester_id;
        $friendIds = $rows->where('status', 'accepted')->map($other)->values()->toBase();
        $excluded = $rows->map($other)->toBase()->push($user->id)->unique()->values();

        return self::rank($user, $friendIds, $excluded, $take);
    }

    public static function rank(User $user, Collection $friendIds, Collection $excluded, int $take = 12): Collection
    {
        // How many of the user's friends each friend-of-a-friend knows.
        $mutual = Friendship::where('status', 'accepted')
            ->where(fn ($q) => $q->whereIn('requester_id', $friendIds)->orWhereIn('addressee_id', $friendIds))
            ->get(['requester_id', 'addressee_id'])
            ->flatMap(fn (Friendship $f) => [
                $friendIds->contains($f->requester_id) ? $f->addressee_id : null,
                $friendIds->contains($f->addressee_id) ? $f->requester_id : null,
            ])
            ->filter(fn ($id) => $id && ! $excluded->contains($id))
            ->countBy();

        $candidates = User::where('status', 'approved')
            ->where('profile_privacy', '!=', 'only_me')
            ->whereNotIn('id', $excluded)
            ->whereNotIn('id', Blocks::idsFor($user))
            ->when($user->role === 'student', fn ($q) => $q->where('role', 'student'))
            ->where(function ($q) use ($user, $mutual) {
                $q->whereIn('id', $mutual->keys());
                if (filled($user->section)) {
                    $q->orWhere('section', $user->section);
                }
                if (filled($user->grade)) {
                    $q->orWhere('grade', $user->grade);
                }
            })
            ->limit(60)
            ->get();

        return $candidates
            ->each(function (User $person) use ($user, $mutual) {
                $count = $mutual->get($person->id, 0);
                $sameSection = filled($user->section) && $person->section === $user->section;
                $sameGrade = filled($user->grade) && $person->grade === $user->grade;
                $person->suggestion_score = $count * 10 + ($sameSection ? 5 : 0) + ($sameGrade ? 2 : 0);
                $person->suggestion_reason = match (true) {
                    $count > 0 => $count.' '.Str::plural('friend', $count).' in common',
                    $sameSection => 'Same section ('.$person->section.')',
                    default => 'Same grade ('.$person->grade.')',
                };
            })
            ->sortByDesc('suggestion_score')
            ->take($take)
            ->values()
            ->toBase();
    }
}
