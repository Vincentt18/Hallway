<?php

namespace App\Support;

use App\Models\Event;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * An event as a calendar file (.ics, RFC 5545) for Apple Calendar, Outlook and phones, and
 * as a Google Calendar link. Times are written in UTC, so every calendar shows them in its
 * own time zone. Events without an end time last an hour.
 */
class EventCalendar
{
    public static function ics(Event $event): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.self::text(config('app.name')).'//Events//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            // Stable, so adding the same event again updates it instead of making a copy.
            'UID:event-'.$event->id.'@'.(parse_url(config('app.url'), PHP_URL_HOST) ?: 'hallway'),
            'DTSTAMP:'.self::utc(now()),
            'DTSTART:'.self::utc($event->starts_at),
            'DTEND:'.self::utc(self::endsAt($event)),
            'SUMMARY:'.self::text($event->title),
            'URL:'.route('events.show', $event),
        ];
        if ($event->location) {
            $lines[] = 'LOCATION:'.self::text($event->location);
        }
        $lines[] = 'DESCRIPTION:'.self::text(trim(($event->description ? $event->description."\n\n" : '').route('events.show', $event)));
        if ($event->updated_at) {
            $lines[] = 'LAST-MODIFIED:'.self::utc($event->updated_at);
        }
        array_push($lines,
            // A reminder an hour before.
            'BEGIN:VALARM',
            'ACTION:DISPLAY',
            'DESCRIPTION:'.self::text($event->title),
            'TRIGGER:-PT1H',
            'END:VALARM',
            'END:VEVENT',
            'END:VCALENDAR',
        );

        return implode("\r\n", array_map(self::fold(...), $lines))."\r\n";
    }

    /** Opens Google Calendar's "new event" page filled in. Nothing is sent until the person saves it there. */
    public static function googleUrl(Event $event): string
    {
        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => $event->title,
            'dates' => self::utc($event->starts_at).'/'.self::utc(self::endsAt($event)),
            'details' => Str::limit(trim(($event->description ? $event->description."\n\n" : '').route('events.show', $event)), 1500),
            'location' => (string) $event->location,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** A safe file name, like "science-fair.ics". */
    public static function filename(Event $event): string
    {
        return (Str::slug($event->title) ?: 'event').'.ics';
    }

    private static function endsAt(Event $event): CarbonInterface
    {
        return $event->ends_at && $event->ends_at->gt($event->starts_at)
            ? $event->ends_at
            : $event->starts_at->copy()->addHour();
    }

    private static function utc(CarbonInterface $time): string
    {
        return $time->copy()->utc()->format('Ymd\THis\Z');
    }

    /** Escapes text values: backslashes, semicolons, commas and line breaks. */
    private static function text(string $value): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", $value);

        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\;', '\,', '\n'], $value);
    }

    /** Lines longer than 75 bytes continue on the next line after a space, without splitting a character. */
    private static function fold(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }
        $parts = [];
        $current = '';
        $limit = 75;
        foreach (mb_str_split($line) as $char) {
            if (strlen($current) + strlen($char) > $limit) {
                $parts[] = $current;
                $current = '';
                $limit = 74; // continuation lines start with a space
            }
            $current .= $char;
        }
        $parts[] = $current;

        return implode("\r\n ", $parts);
    }
}
