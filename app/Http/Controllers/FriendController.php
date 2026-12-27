<?php

namespace App\Http\Controllers;

use App\Models\Friendship;
use App\Models\User;
use App\Notifications\FriendRequestNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FriendController extends Controller
{
    public function index(): View
    {
        $user = request()->user();
        $incoming = Friendship::with('requester')->whereHas('requester')->where('addressee_id', $user->id)->where('status', 'pending')->latest()->get();
        // A declined request is still listed as sent, so its sender isn't told it was declined.
        $outgoing = Friendship::with('addressee')->whereHas('addressee')->where('requester_id', $user->id)->whereIn('status', ['pending', 'declined'])->latest()->get();

        $friendIds = Friendship::where('status', 'accepted')
            ->where(fn ($q) => $q->where('requester_id', $user->id)->orWhere('addressee_id', $user->id))
            ->get()
            ->map(fn ($friendship) => $friendship->requester_id === $user->id ? $friendship->addressee_id : $friendship->requester_id);

        $excluded = $friendIds->toBase()
            ->concat([$user->id])
            ->concat($incoming->pluck('requester_id'))
            ->concat($outgoing->pluck('addressee_id'))
            ->unique()
            ->values();
        $suggestions = $this->suggestionsFor($user, $friendIds->toBase(), $excluded);

        $friends = User::whereIn('id', $friendIds)->orderBy('name')->get();

        return view('friends.index', compact('incoming', 'outgoing', 'suggestions', 'friends'));
    }

    /**
     * Up to 12 people to suggest, each with the reason: friends in common first, then the
     * same section, then the same grade. People who chose "Only me" are never suggested.
     *
     * @param  Collection<int, int>  $friendIds
     * @param  Collection<int, int>  $excluded
     * @return Collection<int, User>
     */
    private function suggestionsFor(User $user, Collection $friendIds, Collection $excluded): Collection
    {
        // How many of the user's friends each friend-of-a-friend knows.
        $mutual = Friendship::where('status', 'accepted')
            ->where(fn ($q) => $q->whereIn('requester_id', $friendIds)->orWhereIn('addressee_id', $friendIds))
            ->get(['requester_id', 'addressee_id'])
            ->flatMap(fn (Friendship $f) => [
                $friendIds->contains($f->requester_id) ? $f->addressee_id : null,
                $friendIds->contains($f->addressee_id) ? $f->requester_id : null,
            ])
            ->filter(fn ($id) => $id && ! $excluded->contains($id))
            ->countBy();

        $candidates = User::where('status', 'approved')
            ->where('profile_privacy', '!=', 'only_me')
            ->whereNotIn('id', $excluded)
            ->where(function ($q) use ($user, $mutual) {
                $q->whereIn('id', $mutual->keys());
                if (filled($user->section)) {
                    $q->orWhere('section', $user->section);
                }
                if (filled($user->grade)) {
                    $q->orWhere('grade', $user->grade);
                }
            })
            ->limit(60)
            ->get();

        return $candidates
            ->each(function (User $person) use ($user, $mutual) {
                $count = $mutual->get($person->id, 0);
                $sameSection = filled($user->section) && $person->section === $user->section;
                $sameGrade = filled($user->grade) && $person->grade === $user->grade;
                $person->suggestion_score = $count * 10 + ($sameSection ? 5 : 0) + ($sameGrade ? 2 : 0);
                $person->suggestion_reason = match (true) {
                    $count > 0 => $count.' '.Str::plural('friend', $count).' in common',
                    $sameSection => 'Same section ('.$person->section.')',
                    default => 'Same grade ('.$person->grade.')',
                };
            })
            ->sortByDesc('suggestion_score')
            ->take(12)
            ->values()
            ->toBase();
    }

    public function send(Request $request, User $user): JsonResponse
    {
        $viewer = $request->user();
        abort_if($user->id === $viewer->id, 422);
        abort_unless($user->status === 'approved', 422, 'This account is not active yet.');

        $friendship = $viewer->friendshipWith($user);
        if ($friendship?->status === 'pending' && $friendship->addressee_id === $viewer->id) {
            // They already asked: adding them back accepts their request.
            $friendship->update(['status' => 'accepted']);

            return $this->state($request, $user);
        }
        if ($friendship?->status === 'declined' && $friendship->addressee_id === $viewer->id) {
            // The viewer turned them down before and has changed their mind.
            $friendship->delete();
            $friendship = null;
        }
        if ($friendship) {
            // Already friends or already asked (a declined request still looks sent to its sender).
            return $this->state($request, $user);
        }

        Friendship::create([
            'requester_id' => $viewer->id,
            'addressee_id' => $user->id,
            'status' => 'pending',
        ]);
        // At most one notification per sender per day, so request/cancel cycles can't flood the recipient.
        $notifiedRecently = $user->notifications()
            ->where('type', FriendRequestNotification::class)
            ->where('data->sender_id', $viewer->id)
            ->where('created_at', '>=', now()->subDay())
            ->exists();
        if (! $notifiedRecently) {
            $user->notify(new FriendRequestNotification($viewer));
        }

        return $this->state($request, $user);
    }

    public function respond(Request $request, Friendship $friendship, string $status): JsonResponse
    {
        abort_unless($friendship->addressee_id === $request->user()->id, 403);
        abort_unless($friendship->status === 'pending', 422, 'This request has already been answered.');
        abort_unless(in_array($status, ['accepted', 'declined'], true), 422);
        $friendship->update(['status' => $status]);

        return $this->state($request, $friendship->requester);
    }

    /** Unfriend, cancel a sent request, or withdraw from a declined one. */
    public function remove(Request $request, User $user): JsonResponse
    {
        Friendship::where(fn ($q) => $q
            ->where(fn ($q) => $q->where('requester_id', $request->user()->id)->where('addressee_id', $user->id))
            ->orWhere(fn ($q) => $q->where('requester_id', $user->id)->where('addressee_id', $request->user()->id)))
            ->delete();

        return $this->state($request, $user);
    }

    /** The new status, plus a fresh friend button for the page to swap in. */
    private function state(Request $request, User $user): JsonResponse
    {
        $friendship = $request->user()->friendshipWith($user);
        $status = $request->user()->friendStatusFrom($user, $friendship);

        return response()->json([
            'ok' => true,
            'status' => $status,
            'html' => Blade::render(
                '<x-friend-button :user="$user" :status="$status" :friendship="$friendship" :full="$full" />',
                ['user' => $user, 'status' => $status, 'friendship' => $friendship, 'full' => $request->boolean('full')],
            ),
        ]);
    }
}
