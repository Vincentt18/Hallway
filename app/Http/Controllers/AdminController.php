<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Comment;
use App\Models\ContentFlag;
use App\Models\Event;
use App\Models\GroupFile;
use App\Models\LostFoundItem;
use App\Models\Message;
use App\Models\Post;
use App\Models\Question;
use App\Models\Report;
use App\Models\SchoolGroup;
use App\Models\SchoolRoster;
use App\Models\Setting;
use App\Models\Suggestion;
use App\Models\TutoringPost;
use App\Models\User;
use App\Notifications\ModerationWarningNotification;
use App\Notifications\ReportOutcomeNotification;
use App\Support\Branding;
use App\Support\GroupHandover;
use App\Support\ImageSanitizer;
use App\Support\Like;
use App\Support\MailBudget;
use App\Support\Media;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $stats = [
            'users' => User::count(),
            'pending' => User::where('status', 'pending')->count(),
            'posts_today' => Post::whereDate('created_at', today())->count(),
            'open_reports' => Report::where('status', 'open')->count(),
            'open_flags' => ContentFlag::where('status', 'open')->count(),
            'new_suggestions' => Suggestion::where('status', 'new')->count(),
            'groups' => SchoolGroup::count(),
            // Students who opened Hallway in the last 7 days.
            'active_week' => User::where('role', 'student')->where('last_active_at', '>=', now()->subDays(7))->count(),
            'emails_today' => MailBudget::sentToday(),
        ];
        $mail = [
            'limit' => MailBudget::limit(),
            'sent' => $stats['emails_today'],
            'verification' => MailBudget::sentToday('verification'),
            'warning' => MailBudget::nearlyExhausted(),
            'exhausted' => MailBudget::exhausted(),
        ];
        // One entry per day for the last 30 days, including days nobody signed up, so the chart
        // shows quiet days as gaps rather than skipping them.
        $perDay = User::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', today()->subDays(29))
            ->groupBy('date')
            ->pluck('count', 'date');
        $newUsers = collect(range(29, 0))->map(fn (int $daysAgo) => [
            'date' => $day = today()->subDays($daysAgo),
            'count' => (int) ($perDay[$day->toDateString()] ?? 0),
        ]);
        $postsByDay = Post::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', today()->subDays(29))
            ->groupBy('date')
            ->pluck('count', 'date');
        $postsPerDay = collect(range(29, 0))->map(fn (int $daysAgo) => [
            'date' => $day = today()->subDays($daysAgo),
            'count' => (int) ($postsByDay[$day->toDateString()] ?? 0),
        ]);
        // Reports per week (weeks start on Monday) for the last 12 weeks, this week included:
        // a rising line is an early sign that something is going wrong somewhere.
        $firstWeek = today()->startOfWeek()->subWeeks(11);
        $reportsByWeek = Report::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', $firstWeek)
            ->groupBy('date')
            ->pluck('count', 'date')
            ->reduce(function (array $weeks, $count, $date) {
                $week = Carbon::parse($date)->startOfWeek()->toDateString();
                $weeks[$week] = ($weeks[$week] ?? 0) + (int) $count;

                return $weeks;
            }, []);
        $reportsPerWeek = collect(range(0, 11))->map(fn (int $i) => [
            'date' => $week = $firstWeek->copy()->addWeeks($i),
            'count' => $reportsByWeek[$week->toDateString()] ?? 0,
        ]);
        $reports = Report::with(['reporter', 'reportable'])->where('status', 'open')->latest()->limit(6)->get();

        return view('admin.dashboard', compact('stats', 'newUsers', 'postsPerDay', 'reportsPerWeek', 'mail', 'reports'));
    }

    public function users(Request $request): View
    {
        // Search by name, email or student ID: finding one student (to approve them, or give
        // them a temporary password) shouldn't mean paging through everyone.
        $search = trim((string) $request->string('q'));
        $users = User::latest()
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => Like::contains(
                Like::contains(Like::contains($q, 'name', $search), 'email', $search, 'or'),
                'student_id', $search, 'or',
            )))
            ->paginate(20)
            ->withQueryString();

        return view('admin.users', compact('users', 'search'));
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,approved,suspended,banned'],
            'role' => ['required', 'in:student,teacher,admin'],
        ]);
        if ($request->user()->id === $user->id) {
            abort_if(
                ($validated['role'] !== 'admin') || in_array($validated['status'], ['banned', 'suspended']),
                422,
                'Administrators cannot demote, suspend, or ban themselves.',
            );
        }
        if ($user->role === 'admin' && $validated['role'] !== 'admin') {
            abort_if(User::where('role', 'admin')->where('status', 'approved')->count() <= 1, 422, 'Cannot remove the last administrator.');
        }
        if ($user->role === 'admin' && in_array($validated['status'], ['banned', 'suspended'], true)) {
            abort_if(User::where('role', 'admin')->where('status', 'approved')->count() <= 1, 422, 'Cannot suspend or ban the last administrator.');
        }
        $user->update($validated);
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'updated_user',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'metadata' => $validated,
        ]);

        return back()->with('status', 'User updated.');
    }

    private function guardReportStatusChange(Request $request, User $target): void
    {
        abort_if(
            $request->user()->is($target),
            422,
            'Administrators cannot suspend or ban themselves.',
        );

        if ($target->role === 'admin' && $target->status === 'approved') {
            abort_if(
                User::where('role', 'admin')->where('status', 'approved')->count() <= 1,
                422,
                'Cannot suspend or ban the last administrator.',
            );
        }
    }

    public function deleteUser(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->id === $user->id, 422, 'Administrators cannot delete themselves.');
        if ($user->role === 'admin') {
            abort_if(User::where('role', 'admin')->where('status', 'approved')->count() <= 1, 422, 'Cannot delete the last administrator.');
        }
        // Their groups stay, with a new owner who can still look after them.
        GroupHandover::handOverAll($user, $request->user());
        $user->delete();
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'deleted_user',
            'subject_type' => User::class,
            'subject_id' => $user->id,
        ]);

        return back()->with('status', 'User deleted.');
    }

    public function reports(): View
    {
        $reports = Report::with([
            'reporter',
            'reviewer',
            'reportable' => fn (MorphTo $morph) => $morph->morphWith([
                Post::class => ['author', 'images', 'group'],
                Comment::class => ['author', 'post.author'],
                Message::class => ['sender'],
                LostFoundItem::class => ['user'],
                Event::class => ['creator'],
                SchoolGroup::class => ['owner'],
                GroupFile::class => ['uploader', 'group'],
                Question::class => ['author', 'teacher'],
                TutoringPost::class => ['author'],
            ]),
        ])->latest()->paginate(20);

        return view('admin.reports', compact('reports'));
    }

    public function updateReport(Request $request, Report $report): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:open,dismissed,resolved'],
            'action' => ['nullable', 'in:none,delete_content,warn,suspend,ban'],
            'reply' => ['nullable', 'string', Rule::in([...array_keys(config('moderation.replies')), 'custom'])],
            'reply_text' => ['nullable', 'required_if:reply,custom', 'string', 'max:500'],
        ], [
            'reply_text.required_if' => 'Write the message to send, or choose a ready-made reply.',
        ]);
        // What the person who reported it is told, besides "it was reviewed".
        $reply = match ($validated['reply'] ?? null) {
            null, '' => null,
            'custom' => trim($validated['reply_text']),
            default => config('moderation.replies')[$validated['reply']],
        };
        $action = $validated['action'] ?? 'none';
        $owner = $report->contentOwner();
        if (in_array($action, ['warn', 'suspend', 'ban'], true) && ! $owner) {
            // Say so instead of marking the report reviewed while nobody was actually acted on.
            return back()->withErrors([
                'action' => 'Could not find who is responsible for this content (their account may be deleted), so no one was warned, suspended or banned.',
            ]);
        }
        if ($owner && in_array($action, ['suspend', 'ban'], true)) {
            $this->guardReportStatusChange($request, $owner);
        }

        $wasOpen = $report->status === 'open';
        $report->update([
            'status' => $validated['status'],
            'reviewed_by' => $request->user()->id,
            'response' => $wasOpen && $validated['status'] !== 'open' && $reply ? $reply : $report->response,
        ]);
        // Let the reporter know it was looked at, once, without saying what was done to whom.
        if ($wasOpen && $validated['status'] !== 'open' && $report->reporter?->exists) {
            $what = match (class_basename($report->reportable_type)) {
                'Comment' => 'comment',
                'Message' => 'message',
                'User' => 'profile',
                'LostFoundItem' => 'Lost & found post',
                'Event' => 'event',
                'SchoolGroup' => 'group',
                'GroupFile' => 'group file',
                'Question' => 'question',
                'TutoringPost' => 'tutoring post',
                default => 'post',
            };
            $report->reporter->notify(new ReportOutcomeNotification($validated['status'], $what, $reply));
        }

        $content = $report->reportable;
        $alreadyDeleted = $content && method_exists($content, 'trashed') && $content->trashed();
        if ($action === 'delete_content' && $content && ! $alreadyDeleted) {
            $content->delete();
        } elseif ($content instanceof Post && $content->isHidden() && $validated['status'] !== 'open') {
            // Reviewed and kept: the post was only hidden until someone looked at it.
            $content->update(['hidden_at' => null]);
        }
        if ($owner && in_array($action, ['warn', 'suspend', 'ban'], true)) {
            if ($action === 'warn') {
                $owner->notify(new ModerationWarningNotification($report->reason));
            }
            $owner->update([
                'status' => $action === 'ban'
                    ? 'banned'
                    : ($action === 'suspend' ? 'suspended' : $owner->status),
            ]);
        }

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'reviewed_report',
            'subject_type' => Report::class,
            'subject_id' => $report->id,
            'metadata' => $validated,
        ]);

        return back()->with('status', 'Report reviewed.');
    }

    public function posts(): View
    {
        $posts = Post::with(['author', 'group'])->latest()->paginate(20);

        return view('admin.posts', compact('posts'));
    }

    public function deletePost(Request $request, Post $post): RedirectResponse
    {
        $post->delete();
        ActivityLog::create(['user_id' => $request->user()->id, 'action' => 'deleted_post', 'subject_type' => Post::class, 'subject_id' => $post->id]);

        return back()->with('status', 'Post deleted.');
    }

    public function settings(): View
    {
        $settings = Setting::pluck('value', 'key');

        return view('admin.settings', compact('settings'));
    }

    public function updateSettings(Request $request, ImageSanitizer $images): RedirectResponse
    {
        $validated = $request->validate([
            'school_name' => ['required', 'string', 'max:150'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        Setting::updateOrCreate(['key' => 'school_name'], ['value' => $validated['school_name']]);
        $oldLogo = Setting::where('key', 'logo')->value('value');
        if ($request->hasFile('logo')) {
            Setting::updateOrCreate(['key' => 'logo'], ['value' => $images->store($request->file('logo'), 'settings', Media::publicDisk(), 'logo')]);
        } elseif ($request->boolean('remove_logo')) {
            Setting::where('key', 'logo')->delete();
        }
        if ($oldLogo && $oldLogo !== Setting::where('key', 'logo')->value('value')) {
            Storage::disk(Media::publicDisk())->delete($oldLogo);
        }

        Branding::forget();

        return back()->with('status', 'Site settings updated.');
    }

    public function importUsers(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);
        $handle = fopen($validated['csv']->getRealPath(), 'r');
        $header = fgetcsv($handle);
        $imported = 0;
        while (($row = fgetcsv($handle)) !== false) {
            if (count($header) !== count($row)) {
                continue;
            }
            $data = array_combine($header, $row);
            $validator = Validator::make($data, [
                'student_id' => ['required', 'string', 'max:50'],
                'name' => ['required', 'string', 'max:255'],
                'grade' => ['nullable', 'string', 'max:50'],
                'section' => ['nullable', 'string', 'max:50'],
            ]);
            if ($validator->fails()) {
                continue;
            }
            SchoolRoster::updateOrCreate(
                ['student_id' => $data['student_id']],
                $validator->validated(),
            );
            $imported++;
        }
        fclose($handle);
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'imported_student_roster',
            'metadata' => ['imported' => $imported],
        ]);

        return back()->with('status', "{$imported} roster records imported.");
    }
}
