<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BannedWord;
use App\Models\ContentFlag;
use App\Models\Question;
use App\Models\User;
use App\Notifications\QuestionAnsweredNotification;
use App\Notifications\QuestionAskedNotification;
use App\Support\Blocks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * "Ask a teacher". Someone picks a teacher and asks, by default without their name: the
 * teacher sees "A student". The teacher answers, and the question and answer are listed for
 * the whole school. Administrators can always see who asked, to stop abuse.
 */
class QuestionController extends Controller
{
    public function index(Request $request): View
    {
        $viewer = $request->user();
        $teachers = $this->teachersFor($viewer);
        $teacherFilter = $request->integer('teacher') ?: null;

        // Waiting for the viewer to answer (teachers), oldest first so nobody waits longest.
        $inbox = $viewer->isTeacher()
            ? Question::where('teacher_id', $viewer->id)->whereNull('answered_at')->with('author')->oldest()->get()
            : collect();
        // Administrators see every unanswered question, to keep an eye on what's asked.
        $unanswered = $viewer->isAdmin()
            ? Question::whereNull('answered_at')->with(['author', 'teacher'])->oldest()->get()
            : collect();
        $mine = Question::where('user_id', $viewer->id)->whereNull('answered_at')->with('teacher')->latest()->get();

        $answered = Question::whereNotNull('answered_at')
            ->when($teacherFilter, fn ($query, int $id) => $query->where('teacher_id', $id))
            ->with(['teacher', 'author'])
            ->latest('answered_at')
            ->paginate(15)
            ->withQueryString();
        $answeredBy = User::whereIn('id', Question::whereNotNull('answered_at')->distinct()->pluck('teacher_id'))->orderBy('name')->get(['id', 'name']);

        return view('questions.index', compact('teachers', 'inbox', 'unanswered', 'mine', 'answered', 'answeredBy', 'teacherFilter'));
    }

    public function store(Request $request): RedirectResponse
    {
        $asker = $request->user();
        $validated = $request->validate([
            'teacher_id' => ['required', 'integer', Rule::in($this->teachersFor($asker)->pluck('id'))],
            'body' => ['required', 'string', 'max:'.Question::MAX_LENGTH],
        ], [
            'teacher_id.required' => 'Choose which teacher to ask.',
            'teacher_id.in' => 'Choose a teacher from the list.',
            'body.required' => 'Write your question.',
        ]);
        $body = trim($validated['body']);
        $word = BannedWord::detect($body);
        if ($word?->severity === 'block') {
            throw ValidationException::withMessages(['body' => 'This question contains language that is not allowed.']);
        }

        $question = Question::create([
            'user_id' => $asker->id,
            'teacher_id' => $validated['teacher_id'],
            'is_anonymous' => $request->boolean('is_anonymous'),
            'body' => $body,
        ]);
        if ($word?->severity === 'warn') {
            ContentFlag::raise($question, $asker, $word->word);
        }
        $question->teacher->notify(new QuestionAskedNotification($question));

        return redirect()->route('questions.index')->with('cleared_draft', 'question')->with('status', $question->is_anonymous
            ? 'Question sent to '.$question->teacher->name.' without your name. You\'ll get a notification when they answer.'
            : 'Question sent to '.$question->teacher->name.'. You\'ll get a notification when they answer.');
    }

    /** The teacher it was asked of answers it (or changes their answer), which lists it for everyone. */
    public function answer(Request $request, Question $question): RedirectResponse
    {
        abort_unless($question->teacher_id === $request->user()->id, 403, 'Only the teacher it was asked of can answer it.');
        $validated = $request->validate([
            'answer' => ['required', 'string', 'max:3000'],
        ], ['answer.required' => 'Write your answer.']);
        $firstAnswer = ! $question->isAnswered();
        $question->update([
            'answer' => trim($validated['answer']),
            'answered_at' => $question->answered_at ?? now(),
        ]);
        if ($firstAnswer && $question->author->exists) {
            $question->author->notify(new QuestionAnsweredNotification($question));
        }

        return redirect()->to(route('questions.index').'#question-'.$question->id)
            ->with('status', $firstAnswer ? 'Answer posted. Everyone at school can now read it.' : 'Answer updated.');
    }

    /**
     * Removes a question: the asker while it's unanswered (changed their mind), the teacher it
     * was asked of (not a question for them, or not appropriate), or an administrator.
     */
    public function destroy(Request $request, Question $question): RedirectResponse
    {
        $user = $request->user();
        $allowed = $user->isAdmin()
            || $question->teacher_id === $user->id
            || ($question->user_id === $user->id && ! $question->isAnswered());
        abort_unless($allowed, 403);
        $question->delete();
        if ($question->user_id !== $user->id) {
            ActivityLog::create([
                'user_id' => $user->id,
                'action' => 'deleted_question',
                'subject_type' => Question::class,
                'subject_id' => $question->id,
                'metadata' => ['teacher_id' => $question->teacher_id, 'answered' => $question->isAnswered()],
            ]);
        }

        return redirect()->route('questions.index')->with('status', $question->user_id === $user->id ? 'Question withdrawn.' : 'Question removed.');
    }

    /** Teachers this person can ask: approved, not themselves, and not blocked either way. */
    private function teachersFor(User $user): Collection
    {
        return User::where('role', 'teacher')
            ->where('status', 'approved')
            ->whereKeyNot($user->id)
            ->whereNotIn('id', Blocks::idsFor($user))
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
