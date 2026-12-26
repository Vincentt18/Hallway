<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ContentFlag;
use App\Notifications\ModerationWarningNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContentFlagController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString() ?: 'open';
        abort_unless(in_array($status, ['open', 'kept', 'removed', 'all'], true), 404);

        $flags = ContentFlag::with(['flaggable', 'author', 'reviewer'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.flags', compact('flags', 'status'));
    }

    public function update(Request $request, ContentFlag $flag): RedirectResponse
    {
        abort_unless($flag->status === 'open', 422, 'This item has already been reviewed.');
        $validated = $request->validate([
            'decision' => ['required', 'in:keep,remove'],
            'warn_author' => ['sometimes', 'boolean'],
        ]);

        $content = $flag->flaggable;
        if ($validated['decision'] === 'remove' && $content) {
            $content->delete();
        }
        $flag->update([
            'status' => $validated['decision'] === 'remove' ? 'removed' : 'kept',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $warned = $request->boolean('warn_author') && ! $flag->author->isDeletedPlaceholder();
        if ($warned) {
            $flag->author->notify(new ModerationWarningNotification('language that is not allowed'));
        }

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'reviewed_flagged_content',
            'subject_type' => ContentFlag::class,
            'subject_id' => $flag->id,
            'metadata' => [
                'decision' => $validated['decision'],
                'warned_author' => (bool) $warned,
                'word' => $flag->word,
                'content_type' => class_basename($flag->flaggable_type),
                'content_id' => $flag->flaggable_id,
            ],
        ]);

        return back()->with('status', $validated['decision'] === 'remove' ? 'Content removed.' : 'Content kept.');
    }
}
