<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Suggestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SuggestionController extends Controller
{
    public function index(Request $request): View
    {
        // The student's own suggestions, so they can see what happened to each one.
        $suggestions = $request->user()->suggestions()->with('responder')->latest()->limit(20)->get();

        return view('suggestions.index', compact('suggestions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(['body' => ['required', 'string', 'min:10', 'max:5000']]);
        $suggestion = Suggestion::create([
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'suggestion_submitted',
            'subject_type' => Suggestion::class,
            'subject_id' => $suggestion->id,
        ]);

        return back()->with('status', 'Thanks! Your suggestion was sent to the school.');
    }
}
