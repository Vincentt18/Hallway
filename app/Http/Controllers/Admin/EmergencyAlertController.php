<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\EmergencyAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Sets or clears the red banner shown on every page (see App\Support\EmergencyAlert). */
class EmergencyAlertController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:'.EmergencyAlert::MAX_LENGTH],
            'until' => ['nullable', 'date', 'after:now'],
        ], [
            'message.required' => 'Write what everyone needs to know.',
            'until.after' => 'Choose a time in the future, or leave it empty to keep the alert up until you clear it.',
        ]);
        $until = isset($validated['until']) ? Carbon::parse($validated['until']) : null;
        EmergencyAlert::set($validated['message'], $until, $request->user()->name);
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'set_emergency_alert',
            'metadata' => ['message' => trim($validated['message']), 'until' => $until?->toIso8601String()],
        ]);

        return redirect()->to(route('admin.settings').'#emergency-alert')
            ->with('status', 'The alert is now showing on every page'.($until ? ' until '.$until->format('D, M j, g:i A') : '').'.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        EmergencyAlert::clear();
        ActivityLog::create(['user_id' => $request->user()->id, 'action' => 'cleared_emergency_alert']);

        return redirect()->to(route('admin.settings').'#emergency-alert')->with('status', 'The alert was taken down.');
    }
}
