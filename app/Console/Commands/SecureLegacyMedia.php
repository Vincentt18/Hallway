<?php

namespace App\Console\Commands;

use App\Models\GroupFile;
use App\Models\Message;
use App\Models\PostImage;
use App\Support\Media;
use Illuminate\Console\Command;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class SecureLegacyMedia extends Command
{
    protected $signature = 'media:secure-private {--dry-run}';

    protected $description = 'Move legacy private media from the public disk to private storage';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $moved = 0;
        $skipped = 0;
        $public = Storage::disk(Media::publicDisk());
        $local = Storage::disk(Media::privateDisk());

        foreach (PostImage::whereHas('post', fn ($query) => $query
            ->whereIn('visibility', ['friends', 'group'])
            ->orWhereNotNull('group_id'))->cursor() as $image) {
            if (str_starts_with($image->path, 'posts-private/')) {
                continue;
            }

            if ($dryRun) {
                if ($public->exists($image->path) || $local->exists($image->path)) {
                    $moved++;
                } else {
                    $skipped++;
                }

                continue;
            }

            $extension = pathinfo($image->path, PATHINFO_EXTENSION);
            $suffix = preg_match('/^[a-zA-Z0-9]{1,10}$/', $extension) ? '.'.$extension : '';
            $destination = 'posts-private/'.Str::uuid().$suffix;

            if ($this->movePostImage($image->path, $destination)) {
                $image->update(['path' => $destination]);
                $moved++;
            } else {
                $skipped++;
            }
        }

        foreach (Message::whereNotNull('image')->cursor() as $message) {
            if ($dryRun) {
                $public->exists($message->image) ? $moved++ : $skipped++;

                continue;
            }

            $destination = $this->moveSharedPath($message->image);
            if ($destination) {
                if ($destination !== $message->image) {
                    $message->update(['image' => $destination]);
                }
                $moved++;
            } else {
                $skipped++;
            }
        }

        foreach (GroupFile::cursor() as $file) {
            if ($dryRun) {
                $public->exists($file->path) ? $moved++ : $skipped++;

                continue;
            }

            $destination = $this->moveSharedPath($file->path);
            if ($destination) {
                if ($destination !== $file->path) {
                    $file->update(['path' => $destination]);
                }
                $moved++;
            } else {
                $skipped++;
            }
        }

        $this->info(($dryRun ? 'Would secure ' : 'Secured ').$moved.' file(s); '.$skipped.' unchanged or missing.');

        return self::SUCCESS;
    }

    private function movePostImage(string $source, string $destination): bool
    {
        $public = Storage::disk(Media::publicDisk());
        $local = Storage::disk(Media::privateDisk());

        if ($public->exists($source)) {
            $this->copyAndDelete($public, $local, $source, $destination);

            return true;
        }

        if ($local->exists($source)) {
            if (! $local->move($source, $destination)) {
                throw new RuntimeException("Unable to move private post image [{$source}].");
            }

            return true;
        }

        return false;
    }

    private function moveSharedPath(string $path): ?string
    {
        $public = Storage::disk(Media::publicDisk());
        $local = Storage::disk(Media::privateDisk());

        if (! $public->exists($path)) {
            return null;
        }

        $destination = $path;
        if ($local->exists($path)) {
            if ($public->checksum($path) === $local->checksum($path)) {
                if (! $public->delete($path)) {
                    throw new RuntimeException("Unable to remove public duplicate [{$path}].");
                }

                return $path;
            }

            $extension = pathinfo($path, PATHINFO_EXTENSION);
            $suffix = preg_match('/^[a-zA-Z0-9]{1,10}$/', $extension) ? '.'.$extension : '';
            $destination = 'private-media/'.Str::uuid().$suffix;
        }

        $this->copyAndDelete($public, $local, $path, $destination);

        return $destination;
    }

    private function copyAndDelete(
        FilesystemAdapter $sourceDisk,
        FilesystemAdapter $destinationDisk,
        string $source,
        string $destination,
    ): void {
        $stream = $sourceDisk->readStream($source);
        if (! is_resource($stream)) {
            throw new RuntimeException("Unable to read legacy media [{$source}].");
        }

        try {
            if (! $destinationDisk->writeStream($destination, $stream)) {
                throw new RuntimeException("Unable to copy legacy media [{$source}].");
            }
        } finally {
            fclose($stream);
        }

        if (! $destinationDisk->exists($destination) || ! $sourceDisk->delete($source)) {
            throw new RuntimeException("Unable to complete private media migration [{$source}].");
        }

    }
}
