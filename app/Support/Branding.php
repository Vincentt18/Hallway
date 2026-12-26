<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * The product name (APP_NAME, "Hallway") plus the school name and logo set under
 * Admin → Settings. Settings are cached; updateSettings() clears the cache.
 */
class Branding
{
    public const CACHE_KEY = 'branding.settings';

    public static function appName(): string
    {
        return (string) config('app.name', 'Hallway');
    }

    public static function schoolName(): ?string
    {
        return self::settings()['school_name'] ?? null;
    }

    public static function logoUrl(): ?string
    {
        $logo = self::settings()['logo'] ?? null;

        return $logo ? Storage::url($logo) : null;
    }

    /** First letter of the app name, for the logo tile when no logo is uploaded. */
    public static function initial(): string
    {
        return mb_strtoupper(mb_substr(self::appName(), 0, 1));
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<string, string> */
    private static function settings(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, fn () => Setting::pluck('value', 'key')->all());
        } catch (Throwable) {
            // Branding must never break a page, e.g. before migrations have run.
            return [];
        }
    }
}
