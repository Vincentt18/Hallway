<?php

namespace App\Http\Controllers;

use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PollController extends Controller
{
    public function index(): View
    {
        $polls = Poll::with(['options' => fn ($query) => $query->withCount('votes')])
            ->withCount('votes')
            ->latest()
            ->paginate(12);
        $votes = PollVote::where('user_id', request()->user()->id)->pluck('poll_option_id', 'poll_id');

        return view('polls.index', compact('polls', 'votes'));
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
        abort_if($poll->closes_at && $poll->closes_at->isPast(), 422);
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
        $request->merge([
            'options' => collect(preg_split('/\r\n|\r|\n/', (string) $request->input('options')))
                ->map(fn ($option) => trim($option))
                ->filter()
                ->values()
                ->all(),
        ]);
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'closes_at' => ['nullable', 'date', 'after:now'],
            'options' => ['required', 'array', 'min:2', 'max:10'],
            'options.*' => ['required', 'string', 'max:100', 'distinct'],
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
}
