<?php

namespace App\Support;

use App\Models\Event;
use App\Models\GroupFile;
use App\Models\LostFoundItem;
use App\Models\Message;
use App\Models\Post;
use App\Models\SchoolGroup;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Removes uploaded files when the content they belong to is deleted, from whichever screen
 * deletes it (the author, a moderator, a report, a group or account deletion). Without this,
 * photos and files of deleted content stay in storage, private ones included.
 *
 * Files are removed only once the database change is saved, so nothing is lost if the
 * deletion fails part-way.
 */
class MediaCleanup
{
    public static function register(): void
    {
        // Before the row goes: if a post were ever removed for good, the database would take
        // its photo list with it.
        Post::deleting(fn (Post $post) => self::postImages($post));
        Event::deleted(fn (Event $event) => self::publicPicture($event, 'cover'));
        LostFoundItem::deleted(fn (LostFoundItem $item) => self::publicPicture($item, 'photo'));
        Message::deleted(fn (Message $message) => self::messageImages([$message->image]));
        GroupFile::deleted(fn (GroupFile $file) => self::later(Media::privateDisk(), [$file->path]));

        // A deleted group takes its posts and shared files with it: nobody can open them anymore.
        SchoolGroup::deleted(function (SchoolGroup $group) {
            $group->posts()->withTrashed()->with('images')->get()->each(
                fn (Post $post) => $post->trashed() ? self::postImages($post) : $post->delete(),
            );
            $group->files()->get()->each->delete();
        });

        // An account deleted by an administrator keeps its posts (shown as "Deleted user"),
        // but its pictures are never shown again. An account its owner deletes is removed
        // for good, and the database takes its content with it: collect the files first.
        User::deleted(fn (User $user) => self::publicPicture($user, 'avatar', 'cover'));
        User::forceDeleting(fn (User $user) => self::everythingOf($user));
    }

    /** Which disk a post photo is on: private posts' photos live under posts-private/. */
    public static function postImageDisk(string $path): string
    {
        return str_starts_with($path, 'posts-private/') ? Media::privateDisk() : Media::publicDisk();
    }

    /**
     * Delete a model's own pictures and, when the row stays behind (soft deletion), stop it
     * pointing at files that are gone.
     */
    private static function publicPicture(Model $model, string ...$columns): void
    {
        $paths = array_filter(array_map(fn (string $column) => $model->getAttribute($column), $columns));
        if ($paths === []) {
            return;
        }

        self::later(Media::publicDisk(), $paths);
        if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
            $model->forceFill(array_fill_keys($columns, null))->saveQuietly();
        }
    }

    private static function postImages(Post $post): void
    {
        foreach ($post->images()->pluck('path') as $path) {
            self::later(self::postImageDisk($path), [$path]);
        }
    }

    private static function everythingOf(User $user): void
    {
        Post::withTrashed()->where('user_id', $user->id)->with('images')->get()->each(fn (Post $post) => self::postImages($post));
        self::messageImages(Message::where('sender_id', $user->id)->pluck('image')->all());
        self::later(Media::privateDisk(), GroupFile::where('uploaded_by', $user->id)->pluck('path')->all());
        self::later(Media::publicDisk(), Event::withTrashed()->where('creator_id', $user->id)->pluck('cover')->all());
        self::later(Media::publicDisk(), LostFoundItem::withTrashed()->where('user_id', $user->id)->pluck('photo')->all());
    }

    /**
     * Chat pictures are private; ones sent before that change may still be on the public disk.
     *
     * @param  array<int, string|null>  $paths
     */
    private static function messageImages(array $paths): void
    {
        self::later(Media::privateDisk(), $paths);
        self::later(Media::publicDisk(), $paths);
    }

    /** @param  array<int, string|null>  $paths */
    private static function later(string $disk, array $paths): void
    {
        $paths = array_values(array_filter($paths));
        if ($paths !== []) {
            DB::afterCommit(fn () => Storage::disk($disk)->delete($paths));
        }
    }
}
