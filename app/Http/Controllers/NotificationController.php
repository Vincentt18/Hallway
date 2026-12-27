<?php

namespace App\Http\Controllers;

use App\Support\NotificationLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NotificationController extends Controller
{
    public function index(): Response
    {
        $notifications = request()->user()->notifications()->latest()->paginate(20);

        // Never kept by the browser: coming Back after opening one must show it as read.
        return response()
            ->view('notifications.index', compact('notifications'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function dropdown(): JsonResponse
    {
        $user = request()->user();

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'notifications' => $user->notifications()->latest()->limit(8)->get()->map(fn ($item) => [
                'id' => $item->id,
                'title' => data_get($item->data, 'title', 'Notification'),
                'message' => data_get($item->data, 'message', ''),
                'read' => $item->read_at !== null,
                'url' => NotificationLink::target($item) ? route('notifications.open', $item->id) : null,
            ]),
        ]);
    }

    /** Mark it read and go to what it is about. */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->findOrFail($notification);
        $item->markAsRead();

        $target = NotificationLink::target($item);
        $problem = NotificationLink::unavailable($item, $request->user());
        if (! $target || $problem) {
            return redirect()->route('notifications.index')->with('error', $problem ?? 'There is nothing more to open for that notification.');
        }

        return redirect()->to($target);
    }

    public function read(Request $request, string $notification): JsonResponse|RedirectResponse
    {
        $request->user()->notifications()->findOrFail($notification)->markAsRead();

        return $request->expectsJson()
            ? response()->json(['ok' => true])
            : back();
    }

    public function readAll(Request $request): JsonResponse|RedirectResponse
    {
        // One query, and never a stale list loaded earlier.
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return $request->expectsJson()
            ? response()->json(['ok' => true])
            : redirect()->route('notifications.index')->with('status', 'All notifications marked as read.');
    }
}
