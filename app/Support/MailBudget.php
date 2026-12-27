<?php

namespace App\Support;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\DB;

/**
 * Counts the emails Hallway sends each day. Free email plans cap how many go out a day
 * (Brevo: 300), so the admin dashboard warns before the cap, and verification emails stop
 * being attempted once it's reached instead of failing.
 */
class MailBudget
{
    /** Share of the limit at which the dashboard starts warning. */
    public const WARN_AT = 0.8;

    /** The day's limit, or 0 for none (MAIL_DAILY_LIMIT). */
    public static function limit(): int
    {
        return max(0, (int) config('mail.daily_limit', 300));
    }

    /** Called for every email sent (see AppServiceProvider). */
    public static function record(?string $notification): void
    {
        $kind = match (true) {
            $notification && is_a($notification, VerifyEmail::class, true) => 'verification',
            $notification && is_a($notification, ResetPassword::class, true) => 'password_reset',
            default => 'other',
        };

        DB::table('mail_counts')->upsert(
            [['date' => today()->toDateString(), 'kind' => $kind, 'sent' => 1]],
            ['date', 'kind'],
            ['sent' => DB::raw('mail_counts.sent + 1')],
        );
    }

    /** Emails sent today, of one kind or all together. */
    public static function sentToday(?string $kind = null): int
    {
        return (int) DB::table('mail_counts')
            ->where('date', today()->toDateString())
            ->when($kind, fn ($query) => $query->where('kind', $kind))
            ->sum('sent');
    }

    public static function exhausted(): bool
    {
        return self::limit() > 0 && self::sentToday() >= self::limit();
    }

    public static function nearlyExhausted(): bool
    {
        return self::limit() > 0 && self::sentToday() >= self::limit() * self::WARN_AT;
    }
}
