<?php

namespace App\Http\Controllers;

use App\Http\Requests\Event\StoreEventRequest;
use App\Models\ActivityLog;
use App\Models\Event;
use App\Models\EventRsvp;
use App\Models\SchoolDate;
use App\Models\User;
use App\Notifications\EventChangedNotification;
use App\Support\EventCalendar;
use App\Support\ImageSanitizer;
use App\Support\Media;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $month = $request->string('month')->toString();
        $current = $month && preg_match('/^\d{4}-\d{2}$/', $month)
            ? Carbon::createFromFormat('Y-m', $month)->startOfMonth()
            : now()->startOfMonth();
        $events = Event::withCount(['rsvps'])
            ->whereBetween('starts_at', [$current->copy(), $current->copy()->endOfMonth()])
            ->orderBy('starts_at')
            ->get();
        // Soonest first (it was furthest-first), including events later today.
        $upcoming = Event::where('starts_at', '>=', now()->startOfDay())->orderBy('starts_at')->limit(8)->get();
        // When nothing is planned, the latest past event, so the box is never blank.
        $lastEvent = $upcoming->isEmpty() ? Event::where('starts_at', '<', now()->startOfDay())->latest('starts_at')->first() : null;

        // Holidays, exam weeks and days without classes in this month, and the next few coming up.
        $schoolDates = SchoolDate::overlapping($current->copy(), $current->copy()->endOfMonth())->orderBy('starts_on')->get();
        $nextDates = SchoolDate::overlapping(today(), today()->addMonths(3))->orderBy('starts_on')->limit(5)->get();

        // The list view: everything coming up, then the few that just happened.
        $view = $request->query('view') === 'list' ? 'list' : 'month';
        $list = $view === 'list'
            ? Event::withCount(['rsvps'])->where('starts_at', '>=', now()->startOfDay())->orderBy('starts_at')->paginate(20)->withQueryString()
            : null;
        $recent = $view === 'list'
            ? Event::withCount(['rsvps'])->where('starts_at', '<', now()->startOfDay())->latest('starts_at')->limit(5)->get()
            : collect();

        return view('events.index', compact('current', 'events', 'upcoming', 'lastEvent', 'view', 'list', 'recent', 'schoolDates', 'nextDates'));
    }

    public function create(): View
    {
        abort_unless(in_array(request()->user()->role, ['admin', 'teacher'], true), 403);

        return view('events.create');
    }

    public function store(StoreEventRequest $request, ImageSanitizer $images): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['admin', 'teacher'], true), 403);
        $event = Event::create([
            ...$request->safe()->except(['cover', 'remove_cover']),
            'creator_id' => $request->user()->id,
            'cover' => $request->hasFile('cover')
                ? $images->store($request->file('cover'), 'events', Media::publicDisk(), 'cover')
                : null,
        ]);

        return redirect()->route('events.show', $event)->with('status', 'Event created.');
    }

    public function show(Event $event): View
    {
        $event->loadCount(['rsvps']);
        $rsvp = $event->rsvps()->where('user_id', request()->user()->id)->first();

        return view('events.show', compact('event', 'rsvp'));
    }

    /** The event as a calendar file, for Apple Calendar, Outlook and phones. */
    public function calendar(Event $event): Response
    {
        return response(EventCalendar::ics($event), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.EventCalendar::filename($event).'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function edit(Request $request, Event $event): View
    {
        abort_unless($event->canBeManagedBy($request->user()), 403);

        return view('events.edit', compact('event'));
    }

    public function update(StoreEventRequest $request, Event $event, ImageSanitizer $images): RedirectResponse
    {
        abort_unless($event->canBeManagedBy($request->user()), 403);

        $event->fill($request->safe()->except(['cover', 'remove_cover']));
        $oldCover = $event->getOriginal('cover');
        if ($request->hasFile('cover')) {
            $event->cover = $images->store($request->file('cover'), 'events', Media::publicDisk(), 'cover');
        } elseif ($request->boolean('remove_cover')) {
            $event->cover = null;
        }
        // Only a new time or place is worth a notification; a fixed typo in the title is not.
        $moved = $event->isDirty(['starts_at', 'ends_at', 'location']);
        $newTime = $event->isDirty('starts_at');
        $event->save();
        if ($newTime) {
            // A reminder already sent was for the old time: remind everyone again for the new one.
            $event->rsvps()->update(['reminded_at' => null]);
        }
        if ($oldCover && $oldCover !== $event->cover) {
            Storage::disk(Media::publicDisk())->delete($oldCover);
        }

        $notified = $moved ? $this->notifyAttendees($request, $event, 'updated') : 0;
        $this->log($request, 'updated_event', $event);

        return redirect()->route('events.show', $event)->with('status', $notified
            ? 'Event updated. '.$notified.' '.Str::plural('person', $notified).' who planned to come '.($notified === 1 ? 'was' : 'were').' told about the change.'
            : 'Event updated.');
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        abort_unless($event->canBeManagedBy($request->user()), 403);

        // Tell people before it's gone; only upcoming events need a cancellation notice.
        $notified = $event->hasEnded() ? 0 : $this->notifyAttendees($request, $event, 'cancelled');
        $event->delete();
        $this->log($request, 'deleted_event', $event);

        return redirect()->route('events.index')->with('status', $notified
            ? 'Event cancelled. '.$notified.' '.Str::plural('person', $notified).' who planned to come '.($notified === 1 ? 'was' : 'were').' notified.'
            : 'Event deleted.');
    }

    public function rsvp(Request $request, Event $event): JsonResponse
    {
        abort_if($event->hasEnded(), 422, 'This event has already ended.');
        $validated = $request->validate(['status' => ['required', 'in:going,interested,not_going']]);
        EventRsvp::updateOrCreate(
            ['event_id' => $event->id, 'user_id' => $request->user()->id],
            ['status' => $validated['status']],
        );

        return response()->json(['ok' => true, 'status' => $validated['status']]);
    }

    /** Notify everyone going or interested (except whoever made the change). Returns how many. */
    private function notifyAttendees(Request $request, Event $event, string $change): int
    {
        $people = User::whereIn('id', $event->rsvps()->whereIn('status', ['going', 'interested'])->select('user_id'))
            ->whereKeyNot($request->user()->id)
            ->get();
        Notification::send($people, new EventChangedNotification($event, $change));

        return $people->count();
    }

    private function log(Request $request, string $action, Event $event): void
    {
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => Event::class,
            'subject_id' => $event->id,
        ]);
    }
}
