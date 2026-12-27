<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Suggestion;
use App\Notifications\SuggestionRespondedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Where administrators read the suggestion box, mark suggestions reviewed and reply. */
class AdminSuggestionController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $status = array_key_exists($status, Suggestion::STATUSES) || $status === 'all' ? $status : 'new';

        $counts = Suggestion::toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total);

        $suggestions = Suggestion::with(['author', 'responder'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            // Oldest first while waiting, so nothing sits at the bottom forever; newest first otherwise.
            ->orderBy('created_at', $status === 'new' ? 'asc' : 'desc')
            ->paginate(20)
            ->withQueryString();

        return view('admin.suggestions', compact('suggestions', 'status', 'counts'));
    }

    public function update(Request $request, Suggestion $suggestion): RedirectResponse
    {
        $validated = $request->validate([
            'response' => ['nullable', 'required_without:status', 'string', 'min:2', 'max:2000'],
            'status' => ['nullable', 'required_without:response', Rule::in(['new', 'reviewed'])],
        ]);

        if (filled($validated['response'] ?? null)) {
            $response = trim($validated['response']);
            $changed = $response !== $suggestion->response;
            $suggestion->update([
                'response' => $response,
                'responded_by' => $request->user()->id,
                'responded_at' => now(),
                'status' => 'responded',
            ]);
            // Tell the student about a new or edited reply, unless their account is gone.
            if ($changed && ! $suggestion->author->isDeletedPlaceholder()) {
                $suggestion->author->notify(new SuggestionRespondedNotification($suggestion));
            }
            $this->log($request, 'suggestion_responded', $suggestion);
            $message = 'Reply sent to the student.';
        } else {
            // A suggestion with a reply stays "Replied": the reply is what the student sees.
            abort_if($suggestion->response !== null, 422, 'This suggestion already has a reply.');
            $suggestion->update(['status' => $validated['status']]);
            $this->log($request, 'suggestion_'.$validated['status'], $suggestion);
            $message = $validated['status'] === 'reviewed' ? 'Marked as reviewed.' : 'Moved back to New.';
        }

        return back()->with('status', $message);
    }

    private function log(Request $request, string $action, Suggestion $suggestion): void
    {
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => Suggestion::class,
            'subject_id' => $suggestion->id,
        ]);
    }
}
