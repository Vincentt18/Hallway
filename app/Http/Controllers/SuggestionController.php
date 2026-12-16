<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Suggestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SuggestionController extends Controller
{
    public function index(): View
    {
        return view('suggestions.index');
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

        return back()->with('status', 'Suggestion submitted.');
    }
}
