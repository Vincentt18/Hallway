<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BannedWord;
use App\Models\ContentFlag;
use App\Models\TutoringPost;
use App\Support\Blocks;
use App\Support\TutoringMatches;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The tutoring board: "I can help with …" and "I need help with …", matched by subject.
 * People who match are told, and talk it over in a chat.
 */
class TutoringController extends Controller
{
    /** Open posts one person can have at once. */
    public const MAX_OPEN = 10;

    public function index(Request $request): View
    {
        $viewer = $request->user();
        $kind = array_key_exists($request->query('kind'), TutoringPost::KINDS) ? $request->query('kind') : null;
        $subject = in_array($request->query('subject'), TutoringPost::subjects(), true) ? $request->query('subject') : null;

        $posts = TutoringPost::open()
            ->with('author')
            ->whereNotIn('user_id', Blocks::idsFor($viewer))
            ->whereHas('author', fn ($query) => $query->where('status', 'approved'))
            ->when($kind, fn ($query, string $kind) => $query->where('kind', $kind))
            ->when($subject, fn ($query, string $subject) => $query->where('subject', $subject))
            ->latest()
            ->paginate(18)
            ->withQueryString();
        $mine = TutoringMatches::forUser($viewer);
        $closed = TutoringPost::where('user_id', $viewer->id)->whereNotNull('closed_at')->latest('closed_at')->limit(5)->get();

        return view('tutoring.index', compact('posts', 'mine', 'closed', 'kind', 'subject'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'kind' => ['required', Rule::in(array_keys(TutoringPost::KINDS))],
            'subject' => ['required', Rule::in(TutoringPost::subjects())],
            'body' => ['nullable', 'string', 'max:1000'],
        ], [
            'kind.required' => 'Say whether you can help or need help.',
            'subject.required' => 'Choose a subject.',
            'subject.in' => 'Choose a subject from the list.',
        ]);
        $body = trim((string) ($validated['body'] ?? '')) ?: null;
        $word = $body ? BannedWord::detect($body) : null;
        if ($word?->severity === 'block') {
            throw ValidationException::withMessages(['body' => 'This contains language that is not allowed.']);
        }
        $open = TutoringPost::open()->where('user_id', $user->id);
        if ((clone $open)->count() >= self::MAX_OPEN) {
            throw ValidationException::withMessages(['subject' => 'You already have '.self::MAX_OPEN.' open posts. Close one you no longer need first.']);
        }
        if ((clone $open)->where('kind', $validated['kind'])->where('subject', $validated['subject'])->exists()) {
            throw ValidationException::withMessages(['subject' => 'You already have an open post for '.$validated['subject'].'. Close it first, or keep using that one.']);
        }

        $post = TutoringPost::create([...$validated, 'body' => $body, 'user_id' => $user->id]);
        $post->setRelation('author', $user);
        if ($word?->severity === 'warn') {
            ContentFlag::raise($post, $user, $word->word);
        }
        $told = TutoringMatches::notify($post);

        return redirect()->route('tutoring.index')->with('status', match (true) {
            $told === 0 => 'Posted. We\'ll tell you when someone matches.',
            $post->isOffer() => 'Posted. We let '.$told.' '.($told === 1 ? 'person who needs' : 'people who need').' help with '.$post->subject.' know.',
            default => 'Posted. We let '.$told.' '.($told === 1 ? 'person who offered' : 'people who offered').' to help with '.$post->subject.' know.',
        });
    }

    /** Closes a post (found help, or no longer needed), or opens it again. */
    public function updateStatus(Request $request, TutoringPost $post): RedirectResponse
    {
        abort_unless($post->canBeManagedBy($request->user()), 403);
        $open = $request->validate(['status' => ['required', 'in:open,closed']])['status'] === 'open';
        if ($open && $post->user_id === $request->user()->id && TutoringPost::open()->where('user_id', $post->user_id)->count() >= self::MAX_OPEN) {
            return back()->withErrors(['subject' => 'You already have '.self::MAX_OPEN.' open posts. Close one first.']);
        }
        $duplicate = $open && TutoringPost::open()->where('user_id', $post->user_id)->where('kind', $post->kind)->where('subject', $post->subject)->exists();
        if ($duplicate) {
            return back()->withErrors(['subject' => 'You already have an open post for '.$post->subject.'.']);
        }
        $post->update(['closed_at' => $open ? null : now()]);

        return back()->with('status', $open ? 'Your post is open again.' : 'Closed. It no longer shows on the board.');
    }

    public function destroy(Request $request, TutoringPost $post): RedirectResponse
    {
        abort_unless($post->canBeManagedBy($request->user()), 403);
        $post->delete();
        if ($post->user_id !== $request->user()->id) {
            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'deleted_tutoring_post',
                'subject_type' => TutoringPost::class,
                'subject_id' => $post->id,
                'metadata' => ['subject' => $post->subject, 'posted_by' => $post->user_id],
            ]);
        }

        return redirect()->route('tutoring.index')->with('status', 'Deleted.');
    }
}
