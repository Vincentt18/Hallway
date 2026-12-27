<?php

namespace App\Support;

use Closure;
use Illuminate\Http\UploadedFile;

/** Upload size limits, which are lower on hosts that cap the size of a request. */
class Uploads
{
    /** The most all files of one form may add up to, in KB, or null for no limit. */
    public static function requestKb(): ?int
    {
        $kb = (int) config('uploads.request_kb', 0);

        return $kb > 0 ? $kb : null;
    }

    /** The largest file that can be shared in a group, in KB. */
    public static function groupFileKb(): int
    {
        $kb = max(1, (int) config('uploads.group_file_kb', 10240));

        return self::requestKb() ? min($kb, self::requestKb()) : $kb;
    }

    /** A size in KB as people say it, such as "4 MB" or "2.5 MB". */
    public static function label(int $kb): string
    {
        return rtrim(rtrim(number_format($kb / 1024, 1), '0'), '.').' MB';
    }

    /**
     * A validation rule that refuses a set of files bigger than the request limit together.
     * Pass the fields to add up; the rule is attached to the first of them.
     */
    public static function totalRule(string ...$fields): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($fields) {
            $limit = self::requestKb();
            if (! $limit) {
                return;
            }

            $bytes = 0;
            foreach ($fields as $field) {
                foreach ((array) request()->file($field) as $file) {
                    if ($file instanceof UploadedFile) {
                        $bytes += (int) $file->getSize();
                    }
                }
            }

            if ($bytes > $limit * 1024) {
                $fail('These files add up to more than '.self::label($limit).'. Please choose fewer or smaller ones.');
            }
        };
    }
}
