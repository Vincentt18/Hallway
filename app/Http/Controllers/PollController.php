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
use Illuminate\Validation\ValidationException;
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

        // A quiz keeps its results (and so the right answer) hidden from students until it closes.
        if (! $poll->resultsVisibleTo($request->user())) {
            return response()->json([
                'ok' => true,
                'quiz' => true,
                'message' => 'Answer saved. You\'ll see if you got it right when the quiz closes'.($poll->closes_at ? ' ('.$poll->closes_at->format('M j, g:i A').').' : '.'),
            ]);
        }

        $options = $poll->options()->withCount('votes')->get();
        $total = max(1, $options->sum('votes_count'));
        $results = $options->map(fn ($option) => [
            'id' => $option->id,
            'label' => $option->label,
            'count' => $option->votes_count,
            'percent' => round(($option->votes_count / $total) * 100),
        ]);

        return response()->json(['ok' => true, 'quiz' => $poll->isQuiz(), 'correct_option_id' => $poll->correct_option_id, 'results' => $results]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['teacher', 'admin'], true), 403);
        $request->merge(['options_text' => (string) $request->input('options')]); // the new-poll form gets this back if validation fails
        $correct = $this->splitOptions($request);
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'closes_at' => ['nullable', 'date', 'after:now'],
            ...self::OPTION_RULES,
        ]);
        $poll = DB::transaction(function () use ($request, $validated, $correct) {
            $poll = Poll::create([
                'created_by' => $request->user()->id,
                'question' => $validated['question'],
                'closes_at' => $validated['closes_at'] ?? null,
            ]);
            $this->saveOptions($poll, $validated['options'], $correct);

            return $poll;
        });

        return redirect()->route('polls.index')->with('status', $poll->isQuiz()
            ? 'Quiz created. Students see whether they got it right once it closes.'
            : 'Poll created.');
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

        $correct = null;
        if (! $hasVotes && $request->filled('options')) {
            $correct = $this->splitOptions($request);
        }
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'closes_at' => ['nullable', 'date'],
            ...(! $hasVotes && $request->filled('options') ? self::OPTION_RULES : []),
        ]);

        DB::transaction(function () use ($poll, $validated, $correct) {
            $poll->update([
                'question' => $validated['question'],
                'closes_at' => $validated['closes_at'] ?? null,
            ]);
            if (isset($validated['options'])) {
                $poll->options()->delete();
                $this->saveOptions($poll, $validated['options'], $correct);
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

    /**
     * The form sends one option per line; validate them as a list. A line starting with "*"
     * is the right answer, which makes the poll a quiz. Returns which option that is (from 0),
     * or null for a normal poll.
     */
    private function splitOptions(Request $request): ?int
    {
        $text = (string) $request->input('options');
        $options = collect(preg_split('/\r\n|\r|\n/', $text))
            ->map(fn (string $line) => ['label' => trim(ltrim(trim($line), '*')), 'correct' => str_starts_with(trim($line), '*')])
            ->filter(fn (array $option) => $option['label'] !== '')
            ->values();
        $marked = $options->keys()->filter(fn (int $index) => $options[$index]['correct'])->values();
        if ($marked->count() > 1) {
            throw ValidationException::withMessages(['options' => 'Put * in front of one answer only: the right one.']);
        }
        $request->merge(['options' => $options->pluck('label')->all()]);

        return $marked->first();
    }

    /** @param  list<string>  $labels */
    private function saveOptions(Poll $poll, array $labels, ?int $correct): void
    {
        $options = $poll->options()->createMany(collect($labels)->map(fn ($label) => ['label' => $label])->all());
        $poll->update(['correct_option_id' => $correct === null ? null : $options[$correct]?->id]);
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
