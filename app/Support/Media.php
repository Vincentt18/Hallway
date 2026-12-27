<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Where uploaded files live. On a normal server they sit on the "public" and "local" disks;
 * on hosts that keep no files between requests (such as Vercel) MEDIA_PUBLIC_DISK and
 * MEDIA_PRIVATE_DISK point them at S3-compatible buckets instead.
 *
 * Public files (avatars, covers, public post photos, event covers, Lost & found photos, the
 * logo) are linked to directly. Private ones (photos in private and group posts, chat
 * pictures, group files) are only handed out by controllers that check who is asking.
 */
class Media
{
    /** How long a link to a private file in a bucket keeps working. */
    public const LINK_MINUTES = 5;

    public static function publicDisk(): string
    {
        return (string) config('filesystems.media.public', 'public');
    }

    public static function privateDisk(): string
    {
        return (string) config('filesystems.media.private', 'local');
    }

    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        // Files on this server are linked relative to the site (through the public/storage
        // link), so pictures keep working whatever address the site is opened at.
        return self::isBucket(self::publicDisk())
            ? Storage::disk(self::publicDisk())->url($path)
            : '/storage/'.ltrim($path, '/');
    }

    /**
     * Send a stored file to someone who is allowed to see it. Files in a bucket are not
     * passed through the app (Vercel limits responses to 4.5 MB): the browser is sent to a
     * link that stops working after a few minutes.
     *
     * @param  string|null  $downloadName  save the file under this name instead of showing it
     */
    public static function respond(string $disk, string $path, ?string $downloadName = null): Response
    {
        abort_unless(Storage::disk($disk)->exists($path), 404);

        if (self::isBucket($disk)) {
            $options = $downloadName
                ? ['ResponseContentDisposition' => self::attachment($downloadName)]
                : [];

            return redirect()->away(
                Storage::disk($disk)->temporaryUrl($path, now()->addMinutes(self::LINK_MINUTES), $options),
            );
        }

        return $downloadName
            ? Storage::disk($disk)->download($path, $downloadName)
            : Storage::disk($disk)->response($path);
    }

    /**
     * Origins (scheme and host) that pictures may be loaded from besides this site, for the
     * Content-Security-Policy: the public bucket's address and the host of private links.
     *
     * @return list<string>
     */
    public static function imageOrigins(): array
    {
        $origins = [];

        if (self::isBucket(self::publicDisk())) {
            $origins[] = self::origin((string) config('filesystems.disks.'.self::publicDisk().'.url'));
        }

        if (self::isBucket(self::privateDisk())) {
            try {
                $origins[] = self::origin(Storage::disk(self::privateDisk())->temporaryUrl('probe', now()->addMinute()));
            } catch (Throwable) {
                // Not configured yet: private pictures won't load until it is.
            }
        }

        $own = self::origin((string) config('app.url'));

        return array_values(array_unique(array_filter(
            $origins,
            fn (?string $origin) => $origin && $origin !== $own,
        )));
    }

    private static function isBucket(string $disk): bool
    {
        return config("filesystems.disks.{$disk}.driver") === 's3';
    }

    private static function origin(string $url): ?string
    {
        $parts = parse_url($url);
        if (! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        return $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
    }

    private static function attachment(string $name): string
    {
        $fallback = preg_replace('/[^A-Za-z0-9._ -]/', '_', $name) ?: 'download';

        return 'attachment; filename="'.addcslashes($fallback, '"\\').'"; filename*=UTF-8\'\''.rawurlencode($name);
    }
}
