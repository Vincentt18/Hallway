<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * The emergency alert: one red banner on every page, signed in or not, such as "Classes are
 * suspended today because of the typhoon." Administrators set and clear it in Site settings.
 * It can end by itself at a chosen time.
 */
class EmergencyAlert
{
    public const KEY = 'emergency_alert';

    public const MAX_LENGTH = 300;

    /** @return array{message: string, set_at: Carbon, until: ?Carbon, by: ?string}|null */
    public static function current(): ?array
    {
        // Read once per request: the banner and the settings page both ask.
        $stored = request()->attributes->get(self::KEY);
        if ($stored === null) {
            try {
                $stored = json_decode((string) Setting::where('key', self::KEY)->value('value'), true);
            } catch (Throwable) {
                $stored = null; // never break a page, e.g. before migrations have run
            }
            $stored = is_array($stored) && ($stored['message'] ?? '') !== '' ? $stored : false;
            request()->attributes->set(self::KEY, $stored);
        }
        if ($stored === false) {
            return null;
        }
        $until = ($stored['until'] ?? null) ? Carbon::parse($stored['until']) : null;
        if ($until?->isPast()) {
            return null;
        }

        return [
            'message' => $stored['message'],
            'set_at' => Carbon::parse($stored['set_at']),
            'until' => $until,
            'by' => $stored['by'] ?? null,
        ];
    }

    public static function set(string $message, ?Carbon $until, string $by): void
    {
        Setting::updateOrCreate(['key' => self::KEY], ['value' => json_encode([
            'message' => trim($message),
            'set_at' => now()->toIso8601String(),
            'until' => $until?->toIso8601String(),
            'by' => $by,
        ])]);
        self::flush();
        Branding::forget(); // Branding caches every setting
    }

    public static function clear(): void
    {
        Setting::where('key', self::KEY)->delete();
        self::flush();
        Branding::forget();
    }

    /** Read the setting again on the next call. */
    public static function flush(): void
    {
        request()->attributes->remove(self::KEY);
    }
}
