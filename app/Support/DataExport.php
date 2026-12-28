<?php

namespace App\Support;

use App\Models\Comment;
use App\Models\Event;
use App\Models\EventRsvp;
use App\Models\GroupTask;
use App\Models\LostFoundItem;
use App\Models\Message;
use App\Models\Post;
use App\Models\Question;
use App\Models\Suggestion;
use App\Models\TutoringPost;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * "Download my data": everything a person added to Hallway, as one zip file. Readable JSON
 * files, a README, and their photos (up to uploads.export_photos_mb; the rest are listed).
 * Other people's messages in their chats are included as text, because the conversation is
 * theirs too; other people's photos are not.
 */
class DataExport
{
    private int $photoBytes = 0;

    /** @var list<string> */
    private array $skippedPhotos = [];

    public function __construct(private User $user) {}

    public static function available(): bool
    {
        return class_exists(ZipArchive::class);
    }

    /** Builds the zip in a temporary file and returns its path. The caller deletes it. */
    public function build(): string
    {
        $path = $this->temporaryFile();
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('The zip file could not be created.');
        }

        $user = $this->user;
        $files = [
            'profile.json' => $this->profile($zip),
            'posts.json' => $this->posts($zip),
            'comments.json' => Comment::where('user_id', $user->id)->with('post:id,body')->oldest()->get()
                ->map(fn (Comment $comment) => [
                    'comment' => $comment->body,
                    'on_post' => $comment->post?->body ? mb_strimwidth($comment->post->body, 0, 80, '…') : null,
                    'is_reply' => $comment->parent_id !== null,
                    'written' => $this->date($comment->created_at),
                    'edited' => $this->date($comment->edited_at),
                ])->all(),
            'messages.json' => $this->messages($zip),
            'friends.json' => User::whereIn('id', $user->friendIds())->orderBy('name')->pluck('name')->all(),
            'groups.json' => $user->groups()->orderBy('name')->get()
                ->map(fn ($group) => ['group' => $group->name, 'role' => $group->pivot->role, 'status' => $group->pivot->status])->all(),
            'events.json' => [
                'created' => Event::where('creator_id', $user->id)->oldest('starts_at')->get()
                    ->map(fn (Event $event) => ['title' => $event->title, 'starts' => $this->date($event->starts_at), 'location' => $event->location])->all(),
                'answered' => EventRsvp::where('user_id', $user->id)->with('event')->get()->filter(fn (EventRsvp $rsvp) => $rsvp->event)
                    ->map(fn (EventRsvp $rsvp) => ['event' => $rsvp->event->title, 'starts' => $this->date($rsvp->event->starts_at), 'answer' => str_replace('_', ' ', $rsvp->status)])->values()->all(),
            ],
            'lost-and-found.json' => LostFoundItem::where('user_id', $user->id)->oldest()->get()
                ->map(fn (LostFoundItem $item) => [
                    'title' => $item->title, 'description' => $item->description, 'status' => $item->status,
                    'location' => $item->location, 'posted' => $this->date($item->created_at),
                    'photo' => $this->addPhoto($zip, Media::publicDisk(), $item->photo, 'lost-and-found'),
                ])->all(),
            'questions.json' => Question::where('user_id', $user->id)->with('teacher')->oldest()->get()
                ->map(fn (Question $question) => [
                    'question' => $question->body, 'teacher' => $question->teacher->name,
                    'without_your_name' => $question->is_anonymous, 'answer' => $question->answer,
                    'asked' => $this->date($question->created_at), 'answered' => $this->date($question->answered_at),
                ])->all(),
            'tutoring.json' => TutoringPost::where('user_id', $user->id)->oldest()->get()
                ->map(fn (TutoringPost $post) => [
                    'post' => $post->headline(), 'details' => $post->body,
                    'posted' => $this->date($post->created_at), 'closed' => $this->date($post->closed_at),
                ])->all(),
            'saved-posts.json' => $user->savedPosts()->visibleTo($user)->with('author')->orderByPivot('created_at')->get()
                ->map(fn (Post $post) => [
                    'post' => $post->body ? mb_strimwidth($post->body, 0, 120, '…') : null, 'by' => $post->author->name,
                    'link' => route('posts.show', $post), 'saved' => $this->date($post->pivot->created_at),
                ])->all(),
            'group-tasks.json' => GroupTask::where('user_id', $user->id)->whereHas('group')->with('group')->oldest()->get()
                ->map(fn (GroupTask $task) => [
                    'task' => $task->title, 'group' => $task->group->name,
                    'due' => $task->due_on?->toDateString(), 'done' => $this->date($task->done_at), 'added' => $this->date($task->created_at),
                ])->all(),
            'suggestions.json' => Suggestion::where('user_id', $user->id)->oldest()->get()
                ->map(fn (Suggestion $suggestion) => [
                    'suggestion' => $suggestion->body, 'status' => $suggestion->status,
                    'school_reply' => $suggestion->response, 'sent' => $this->date($suggestion->created_at),
                ])->all(),
        ];

        foreach ($files as $name => $data) {
            $zip->addFromString($name, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
        $zip->addFromString('README.txt', $this->readme($files));
        if (! $zip->close()) {
            throw new RuntimeException('The zip file could not be written.');
        }

        return $path;
    }

    private function profile(ZipArchive $zip): array
    {
        $user = $this->user;

        return [
            'name' => $user->name,
            'email' => $user->email,
            'student_id' => $user->student_id,
            'role' => $user->role,
            'grade' => $user->grade,
            'section' => $user->section,
            'bio' => $user->bio,
            'who_can_see_profile' => $user->profile_privacy,
            'who_can_message' => $user->message_privacy,
            'joined' => $this->date($user->created_at),
            'profile_photo' => $this->addPhoto($zip, Media::publicDisk(), $user->avatar, 'profile'),
            'cover_photo' => $this->addPhoto($zip, Media::publicDisk(), $user->cover, 'profile'),
        ];
    }

    private function posts(ZipArchive $zip): array
    {
        return Post::where('user_id', $this->user->id)->with(['images', 'group:id,name'])->oldest()->get()
            ->map(fn (Post $post) => [
                'post' => $post->body,
                'link' => $post->link,
                'who_could_see' => match ($post->visibility) {
                    'public' => 'Everyone at school', 'friends' => 'Friends', default => 'Group members',
                },
                'group' => $post->group?->name,
                'posted' => $this->date($post->created_at),
                'photos' => $post->images->map(fn ($image) => $this->addPhoto($zip, MediaCleanup::postImageDisk($image->path), $image->path, 'posts'))->filter()->values()->all(),
            ])->all();
    }

    private function messages(ZipArchive $zip): array
    {
        $user = $this->user;

        return $user->conversations()->with(['users:id,name', 'messages' => fn ($messages) => $messages->oldest('id'), 'messages.sender:id,name'])->get()
            ->map(fn ($conversation) => [
                'chat' => $conversation->displayNameFor($user),
                'people' => $conversation->users->pluck('name')->all(),
                'messages' => $conversation->messages->map(fn (Message $message) => [
                    'from' => $message->sender_id === $user->id ? 'You' : $message->sender->name,
                    'message' => $message->body,
                    'sent' => $this->date($message->created_at),
                    // Only your own pictures: the others' belong to them.
                    'picture' => $message->sender_id === $user->id
                        ? $this->addPhoto($zip, Media::privateDisk(), $message->image, 'messages')
                        : ($message->image ? '(a picture sent by '.$message->sender->name.')' : null),
                ])->all(),
            ])->all();
    }

    /** Adds a photo to photos/<folder>/ and returns its name in the zip, or a note if left out. */
    private function addPhoto(ZipArchive $zip, string $disk, ?string $path, string $folder): ?string
    {
        if (! $path) {
            return null;
        }
        try {
            $bytes = Storage::disk($disk)->get($path);
        } catch (Throwable) {
            $bytes = null;
        }
        if ($bytes === null) {
            return null;
        }
        $limit = max(0, (int) config('uploads.export_photos_mb', 50)) * 1024 * 1024;
        $name = 'photos/'.$folder.'/'.basename($path);
        if ($this->photoBytes + strlen($bytes) > $limit) {
            $this->skippedPhotos[] = $name;

            return '(not included: the download has a size limit; ask a school administrator for it)';
        }
        $this->photoBytes += strlen($bytes);
        $zip->addFromString($name, $bytes);

        return $name;
    }

    private function date(?Carbon $date): ?string
    {
        return $date?->format('Y-m-d H:i');
    }

    private function readme(array $files): string
    {
        $lines = [
            'Your Hallway data, downloaded '.now()->format('F j, Y \a\t g:i A').'.',
            '',
            'Each .json file can be opened with any text editor (Notepad works) or a browser.',
            '',
        ];
        foreach ($files as $name => $data) {
            $count = is_array($data) && array_is_list($data) ? count($data) : null;
            $lines[] = str_pad($name, 22).($count === null ? '' : $count.' '.($count === 1 ? 'item' : 'items'));
        }
        $lines[] = 'photos/               your profile, post, message and Lost & found photos';
        if ($this->skippedPhotos) {
            $lines[] = '';
            $lines[] = count($this->skippedPhotos).' photos were too many for one download and were left out:';
            foreach ($this->skippedPhotos as $skipped) {
                $lines[] = '  '.$skipped;
            }
        }

        return implode("\n", $lines)."\n";
    }

    private function temporaryFile(): string
    {
        foreach ([sys_get_temp_dir(), storage_path('framework/cache')] as $folder) {
            if (is_dir($folder) && is_writable($folder) && ($path = @tempnam($folder, 'hallway-export-')) !== false) {
                return $path;
            }
        }

        throw new RuntimeException('There is nowhere to write the zip file.');
    }
}
