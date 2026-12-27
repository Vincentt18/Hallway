<?php

namespace App\Console\Commands;

use App\Models\GroupFile;
use App\Support\ImageSanitizer;
use App\Support\Media;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * One-off clean-up for photos uploaded before uploads were cleaned automatically: removes
 * location and other metadata from every stored image, in place.
 */
class StripImageMetadata extends Command
{
    protected $signature = 'media:strip-metadata {--dry-run : Only count the images that would be cleaned}';

    protected $description = 'Remove location and other metadata from photos that are already stored';

    /** Folders holding uploaded photos, per disk. Group files keep their full size. */
    private const PUBLIC_FOLDERS = ['avatars', 'covers', 'posts', 'events', 'lost-found', 'settings'];

    private const PRIVATE_FOLDERS = ['posts-private', 'messages', 'group-files'];

    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public function handle(ImageSanitizer $images): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $cleaned = 0;
        $failed = 0;

        $disks = [Media::publicDisk() => self::PUBLIC_FOLDERS, Media::privateDisk() => self::PRIVATE_FOLDERS];

        foreach ($disks as $diskName => $folders) {
            $disk = Storage::disk($diskName);
            foreach ($folders as $folder) {
                foreach ($disk->allFiles($folder) as $path) {
                    if (! in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::EXTENSIONS, true)) {
                        continue;
                    }
                    if ($dryRun) {
                        $cleaned++;

                        continue;
                    }

                    try {
                        [$contents] = $images->clean(
                            (string) $disk->get($path),
                            $folder === 'group-files' ? null : ImageSanitizer::MAX_DIMENSION,
                        );
                    } catch (RuntimeException $exception) {
                        $this->warn("Skipped {$diskName}:{$path} ({$exception->getMessage()})");
                        $failed++;

                        continue;
                    }

                    $disk->put($path, $contents);
                    if ($folder === 'group-files') {
                        GroupFile::where('path', $path)->update(['size' => strlen($contents)]);
                    }
                    $cleaned++;
                }
            }
        }

        $this->info(($dryRun ? 'Images to clean: ' : 'Images cleaned: ').$cleaned);
        if ($failed) {
            $this->warn("Images skipped: {$failed}");
        }

        return self::SUCCESS;
    }
}
