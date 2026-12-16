<?php

namespace App\Models;

use Database\Factories\BannedWordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class BannedWord extends Model
{
    /** @use HasFactory<BannedWordFactory> */
    use HasFactory;

    protected $fillable = ['word', 'severity'];

    public static function detect(string $text): ?self
    {
        $words = Cache::remember('banned_words', 3600, fn () => static::query()
            ->get(['word', 'severity'])
            ->map(fn ($item) => ['word' => $item->word, 'severity' => $item->severity])
            ->all());

        foreach ($words as $item) {
            if (preg_match('/\b'.preg_quote($item['word'], '/').'\b/i', $text)) {
                return (new self)->fill($item);
            }
        }

        return null;
    }

    public static function forgetCache(): void
    {
        Cache::forget('banned_words');
    }
}
