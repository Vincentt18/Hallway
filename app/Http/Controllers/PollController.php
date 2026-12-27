<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use App\Support\Like;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PollController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('q'));
        $polls = Poll::with(['creator', 'options' => fn ($query) => $query->withCount('votes')])
            ->withCount('votes')
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => Like::contains($q, 'question', $search)
                ->orWhereHas('options', fn ($options) => Like::contains($options, 'label', $search))))
            // Open polls first (the ones people can still vote in), then closed ones; newest
            // first within each.
            ->orderByRaw('CASE WHEN closes_at IS NOT NULL AND closes_at <= ? THEN 1 ELSE 0 END', [now()])
            ->latest()
            ->paginate(12)
            ->withQueryString();
        $votes = PollVote::where('user_id', request()->user()->id)->pluck('poll_option_id', 'poll_id');

        return view('polls.index', compact('polls', 'votes', 'search'));
    }

    public function vote(Request $request, Poll $poll): JsonResponse
    {
        $validated = $request->validate([
            'option_id' => ['required', 'integer', 'exists:poll_options,id'],
        ]);
        abort_if(
            PollOption::whereKey($validated['option_id'])->where('poll_id', $poll->id)->doesntExist(),
            422,
        );
        abort_if($poll->isClosed(), 422, 'This poll is closed.');
        abort_if($poll->votes()->where('user_id', $request->user()->id)->exists(), 422);

        PollVote::create([
            'poll_id' => $poll->id,
            'poll_option_id' => $validated['option_id'],
            'user_id' => $request->user()->id,
        ]);

        $options = $poll->options()->withCount('votes')->get();
        $total = max(1, $options->sum('votes_count'));
        $results = $options->map(fn ($option) => [
            'id' => $option->id,
            'label' => $option->label,
            'count' => $option->votes_count,
            'percent' => round(($option->votes_count / $total) * 100),
        ]);

        return response()->json(['ok' => true, 'results' => $results]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['teacher', 'admin'], true), 403);
        $this->splitOptions($request);
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'closes_at' => ['nullable', 'date', 'after:now'],
            ...self::OPTION_RULES,
        ]);
        $poll = Poll::create([
            'created_by' => $request->user()->id,
            'question' => $validated['question'],
            'closes_at' => $validated['closes_at'] ?? null,
        ]);
        $poll->options()->createMany(
            collect($validated['options'])->map(fn ($label) => ['label' => $label])->all(),
        );

        return redirect()->route('polls.index')->with('status', 'Poll created.');
    }

    /**
     * Change the question or closing time. The options can only change while nobody has voted,
     * because changing them afterwards would make the existing votes mean something else.
     */
    public function update(Request $request, Poll $poll): RedirectResponse
    {
        abort_unless($poll->canBeManagedBy($request->user()), 403);
        $hasVotes = $poll->votes()->exists();
        abort_if($hasVotes && $request->filled('options'), 422, 'The options can\'t change once people have voted.');

        if (! $hasVotes && $request->filled('options')) {
            $this->splitOptions($request);
        }
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'closes_at' => ['nullable', 'date'],
            ...(! $hasVotes && $request->filled('options') ? self::OPTION_RULES : []),
        ]);

        DB::transaction(function () use ($poll, $validated) {
            $poll->update([
                'question' => $validated['question'],
                'closes_at' => $validated['closes_at'] ?? null,
            ]);
            if (isset($validated['options'])) {
                $poll->options()->delete();
                $poll->options()->createMany(collect($validated['options'])->map(fn ($label) => ['label' => $label])->all());
            }
        });
        $this->log($request, 'updated_poll', $poll);

        return redirect()->route('polls.index')->with('status', 'Poll updated.');
    }

    /** Stop voting now; the results stay visible. */
    public function close(Request $request, Poll $poll): RedirectResponse
    {
        abort_unless($poll->canBeManagedBy($request->user()), 403);
        if (! $poll->isClosed()) {
            $poll->update(['closes_at' => now()]);
            $this->log($request, 'closed_poll', $poll);
        }

        return redirect()->route('polls.index')->with('status', 'Poll closed. The results stay visible.');
    }

    public function destroy(Request $request, Poll $poll): RedirectResponse
    {
        abort_unless($poll->canBeManagedBy($request->user()), 403);
        $poll->delete();
        $this->log($request, 'deleted_poll', $poll);

        return redirect()->route('polls.index')->with('status', 'Poll deleted.');
    }

    private const OPTION_RULES = [
        'options' => ['required', 'array', 'min:2', 'max:10'],
        'options.*' => ['required', 'string', 'max:100', 'distinct'],
    ];

    /** The form sends one option per line; validate them as a list. */
    private function splitOptions(Request $request): void
    {
        $request->merge([
            'options' => collect(preg_split('/\r\n|\r|\n/', (string) $request->input('options')))
                ->map(fn ($option) => trim($option))
                ->filter()
                ->values()
                ->all(),
        ]);
    }

    private function log(Request $request, string $action, Poll $poll): void
    {
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'subject_type' => Poll::class,
            'subject_id' => $poll->id,
        ]);
    }
}
