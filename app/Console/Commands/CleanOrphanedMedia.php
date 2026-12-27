<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\GroupFile;
use App\Models\LostFoundItem;
use App\Models\Message;
use App\Models\PostImage;
use App\Models\Setting;
use App\Models\User;
use App\Support\Media;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes uploaded files that no live content points to anymore: left behind by content
 * deleted before files were cleaned up automatically, or by an upload whose save failed. Files younger than a day are left alone, so an upload still being saved is safe.
 * Runs nightly (App\Support\Maintenance).
 */
class CleanOrphanedMedia extends Command
{
    protected $signature = 'media:clean-orphans
        {--hours=24 : Only delete files older than this}
        {--dry-run : Only list what would be deleted}';

    protected $description = 'Delete uploaded files that no longer belong to anything';

    /** Upload folders, per kind of disk. */
    private const PUBLIC_FOLDERS = ['avatars', 'covers', 'posts', 'events', 'lost-found', 'settings', 'messages', 'group-files'];

    private const PRIVATE_FOLDERS = ['posts-private', 'messages', 'group-files'];

    public function handle(): int
    {
        $used = $this->referencedPaths();
        $cutoff = now()->subHours(max(1, (int) $this->option('hours')))->getTimestamp();
        $dryRun = (bool) $this->option('dry-run');
        $count = 0;

        $disks = [Media::publicDisk() => self::PUBLIC_FOLDERS, Media::privateDisk() => self::PRIVATE_FOLDERS];
        foreach ($disks as $diskName => $folders) {
            $disk = Storage::disk($diskName);
            foreach ($folders as $folder) {
                foreach ($disk->allFiles($folder) as $path) {
                    if (isset($used[$path]) || $disk->lastModified($path) > $cutoff) {
                        continue;
                    }
                    $count++;
                    if ($dryRun) {
                        $this->line("Would delete {$diskName}:{$path}");
                    } else {
                        $disk->delete($path);
                    }
                }
            }
        }

        $this->info(($dryRun ? 'Would delete ' : 'Deleted ')."{$count} unused ".($count === 1 ? 'file' : 'files').'.');

        return self::SUCCESS;
    }

    /** @return array<string, true> every stored path something still points to */
    private function referencedPaths(): array
    {
        // Deleted posts, events, Lost & found items and accounts keep their rows, but their
        // pictures are never shown again, so they don't count.
        $paths = collect()
            ->merge(User::pluck('avatar'))
            ->merge(User::pluck('cover'))
            ->merge(PostImage::whereHas('post')->pluck('path'))
            ->merge(Event::pluck('cover'))
            ->merge(LostFoundItem::pluck('photo'))
            ->merge(Message::pluck('image'))
            ->merge(GroupFile::pluck('path'))
            ->merge(Setting::where('key', 'logo')->pluck('value'))
            ->filter();

        return array_fill_keys($paths->all(), true);
    }
}
