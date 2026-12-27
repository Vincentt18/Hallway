<?php

namespace App\Http\Controllers;

use App\Http\Requests\LostFound\StoreLostFoundRequest;
use App\Models\ActivityLog;
use App\Models\LostFoundItem;
use App\Support\ImageSanitizer;
use App\Support\Like;
use App\Support\LostFoundMatches;
use App\Support\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class LostFoundController extends Controller
{
    /** The tabs above the list. "All" is everything still waiting to be claimed. */
    public const FILTERS = ['all' => 'All', 'lost' => 'Lost', 'found' => 'Found', 'claimed' => 'Claimed'];

    public function index(Request $request): View
    {
        $filter = array_key_exists($request->query('status'), self::FILTERS) ? $request->query('status') : 'all';
        $counts = LostFoundItem::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts['all'] = ($counts['lost'] ?? 0) + ($counts['found'] ?? 0);

        $search = trim((string) $request->string('q'));
        $items = LostFoundItem::with('user')
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => Like::contains(
                Like::contains(Like::contains($q, 'title', $search), 'description', $search, 'or'),
                'location', $search, 'or',
            )))
            ->when($filter === 'all', fn ($query) => $query->where('status', '!=', 'claimed'))
            ->when($filter !== 'all', fn ($query) => $query->where('status', $filter))
            ->when($filter === 'claimed', fn ($query) => $query->orderByDesc('claimed_at'))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('lost-found.index', compact('items', 'filter', 'counts', 'search'));
    }

    public function store(StoreLostFoundRequest $request, ImageSanitizer $images): RedirectResponse
    {
        $item = LostFoundItem::create([
            ...$request->safe()->except(['photo', 'remove_photo']),
            'user_id' => $request->user()->id,
            'photo' => $request->hasFile('photo')
                ? $images->store($request->file('photo'), 'lost-found', Media::publicDisk(), 'photo')
                : null,
        ]);
        $told = $item->status === 'found' ? LostFoundMatches::notify($item) : 0;

        return redirect()->route('lost-found.index', ['status' => $item->status])
            ->with('status', 'Posted "'.$item->title.'". Mark it as claimed once it\'s back with its owner.'
                .($told ? ' We let '.$told.' '.($told === 1 ? 'person who lost something similar' : 'people who lost something similar').' know.' : ''));
    }

    public function edit(Request $request, LostFoundItem $item): View
    {
        abort_unless($item->canBeManagedBy($request->user()), 403);

        return view('lost-found.edit', compact('item'));
    }

    public function update(StoreLostFoundRequest $request, LostFoundItem $item, ImageSanitizer $images): RedirectResponse
    {
        abort_unless($item->canBeManagedBy($request->user()), 403);
        $data = $request->safe()->except(['photo', 'remove_photo']);
        $data['claimed_at'] = $data['status'] === 'claimed' ? ($item->claimed_at ?? now()) : null;

        if ($request->hasFile('photo') || $request->boolean('remove_photo')) {
            $this->deletePhoto($item);
            $data['photo'] = $request->hasFile('photo')
                ? $images->store($request->file('photo'), 'lost-found', Media::publicDisk(), 'photo')
                : null;
        }
        $item->update($data);

        return redirect()->route('lost-found.index', ['status' => $item->status])->with('status', 'Saved your changes.');
    }

    /** Marks an item as back with its owner, or puts it back on the list. */
    public function updateStatus(Request $request, LostFoundItem $item): RedirectResponse
    {
        abort_unless($item->canBeManagedBy($request->user()), 403);
        $validated = $request->validate(['status' => ['required', 'in:lost,found,claimed']]);
        $item->update([
            'status' => $validated['status'],
            'claimed_at' => $validated['status'] === 'claimed' ? now() : null,
        ]);

        return back()->with('status', $item->isClaimed()
            ? '"'.$item->title.'" is marked as claimed. Thanks for closing the loop!'
            : '"'.$item->title.'" is back on the list.');
    }

    /**
     * Removes the item from the list. Its photo is deleted straight away (it may show
     * someone's belongings or name); the record is kept, soft-deleted, for moderation.
     */
    public function destroy(Request $request, LostFoundItem $item): RedirectResponse
    {
        abort_unless($item->canBeManagedBy($request->user()), 403);
        $item->delete(); // its photo goes with it (MediaCleanup)
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'deleted_lost_found_item',
            'subject_type' => LostFoundItem::class,
            'subject_id' => $item->id,
            'metadata' => ['title' => $item->title, 'posted_by' => $item->user_id],
        ]);

        return redirect()->route('lost-found.index')->with('status', 'Deleted "'.$item->title.'".');
    }

    private function deletePhoto(LostFoundItem $item): void
    {
        if ($item->photo) {
            Storage::disk(Media::publicDisk())->delete($item->photo);
        }
    }
}
