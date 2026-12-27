<?php

namespace App\Support;

use App\Models\LostFoundItem;
use App\Models\User;
use App\Notifications\LostFoundMatchNotification;
use Illuminate\Support\Collection;

/**
 * When someone posts a found item, the people who reported a similar lost item hear about it.
 * "Similar" means the titles share a word that names the thing: "Found: blue water bottle"
 * matches "Lost my water bottle", but not "Blue hoodie" (colours and filler words don't count).
 */
class LostFoundMatches
{
    /** Lost items older than this are probably given up on (or found already, but not marked). */
    public const DAYS = 60;

    /** At most this many people are told about one found item, so a vague title can't spam. */
    public const LIMIT = 10;

    /** Words that don't say what the thing is. */
    private const IGNORED = [
        'the', 'and', 'with', 'for', 'from', 'near', 'this', 'that', 'some', 'someone', 'somebody',
        'lost', 'found', 'missing', 'left', 'item', 'items', 'thing', 'things', 'stuff', 'please',
        'help', 'have', 'has', 'was', 'were', 'who', 'any', 'anyone', 'one', 'pair', 'set', 'new',
        'old', 'small', 'big', 'large', 'little', 'mine', 'your', 'his', 'her', 'their', 'our',
        'black', 'white', 'grey', 'gray', 'red', 'blue', 'green', 'yellow', 'orange', 'purple',
        'pink', 'brown', 'silver', 'gold', 'dark', 'light', 'navy', 'beige', 'colored', 'coloured',
        'room', 'gym', 'library', 'cafeteria', 'canteen', 'hallway', 'classroom', 'school',
    ];

    /**
     * The words of a title that name the thing, shortened to their singular ("keys" → "key"),
     * so a "contains" search finds both forms.
     *
     * @return list<string>
     */
    public static function keywords(string $title): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($title), -1, PREG_SPLIT_NO_EMPTY);

        return collect($words)
            ->filter(fn (string $word) => mb_strlen($word) >= 3 && ! in_array($word, self::IGNORED, true) && ! ctype_digit($word))
            ->map(fn (string $word) => mb_strlen($word) > 3 && str_ends_with($word, 's') && ! str_ends_with($word, 'ss')
                ? mb_substr($word, 0, -1)
                : $word)
            ->unique()->values()->all();
    }

    /**
     * Open lost items, by other people, whose title shares a keyword with the found item.
     * One per person (their newest), and nobody who blocked the finder or was blocked by them.
     *
     * @return Collection<int, LostFoundItem>
     */
    public static function lostItemsLike(LostFoundItem $found): Collection
    {
        $keywords = self::keywords($found->title);
        if ($keywords === [] || $found->status !== 'found') {
            return collect();
        }
        $finder = $found->user;
        $blocked = $finder instanceof User && $finder->exists ? Blocks::idsFor($finder) : [];

        return LostFoundItem::query()
            ->where('status', 'lost')
            ->where('user_id', '!=', $found->user_id)
            ->whereNotIn('user_id', $blocked)
            ->where('created_at', '>=', now()->subDays(self::DAYS))
            ->where(function ($query) use ($keywords) {
                foreach ($keywords as $keyword) {
                    Like::contains($query, 'title', $keyword, 'or');
                }
            })
            ->latest()
            ->limit(self::LIMIT * 5)
            ->get()
            ->unique('user_id')
            ->take(self::LIMIT)
            ->values();
    }

    /** Tells the owners of matching lost items. Returns how many people were told. */
    public static function notify(LostFoundItem $found): int
    {
        $matches = self::lostItemsLike($found)->load('user');
        foreach ($matches as $lost) {
            if ($lost->user->exists) {
                $lost->user->notify(new LostFoundMatchNotification($found, $lost));
            }
        }

        return $matches->count();
    }
}
