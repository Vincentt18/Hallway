<?php

namespace App\Http\Controllers;

use App\Http\Requests\Event\StoreEventRequest;
use App\Models\Event;
use App\Models\EventRsvp;
use App\Support\ImageSanitizer;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        return view('events.index', compact('current', 'events', 'upcoming'));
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
            ...$request->safe()->except('cover'),
            'creator_id' => $request->user()->id,
            'cover' => $request->hasFile('cover')
                ? $images->store($request->file('cover'), 'events', 'public', 'cover')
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

    public function rsvp(Request $request, Event $event): JsonResponse
    {
        $validated = $request->validate(['status' => ['required', 'in:going,interested,not_going']]);
        EventRsvp::updateOrCreate(
            ['event_id' => $event->id, 'user_id' => $request->user()->id],
            ['status' => $validated['status']],
        );

        return response()->json(['ok' => true, 'status' => $validated['status']]);
    }
}
