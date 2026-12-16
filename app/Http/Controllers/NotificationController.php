<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(): View
    {
        $notifications = request()->user()->notifications()->latest()->paginate(20);

        return view('notifications.index', compact('notifications'));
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
            ]),
        ]);
    }

    public function read(string $notification): JsonResponse
    {
        $item = request()->user()->notifications()->findOrFail($notification);
        $item->markAsRead();

        return response()->json(['ok' => true]);
    }

    public function readAll(): JsonResponse
    {
        request()->user()->unreadNotifications->markAsRead();

        return response()->json(['ok' => true]);
    }
}
