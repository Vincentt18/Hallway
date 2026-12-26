<?php

namespace App\Http\Controllers;

use App\Http\Requests\LostFound\StoreLostFoundRequest;
use App\Models\LostFoundItem;
use App\Support\ImageSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LostFoundController extends Controller
{
    public function index(Request $request): View
    {
        $items = LostFoundItem::latest()
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('status', $status))
            ->paginate(12);

        return view('lost-found.index', compact('items'));
    }

    public function store(StoreLostFoundRequest $request, ImageSanitizer $images): RedirectResponse
    {
        LostFoundItem::create([
            ...$request->safe()->except('photo'),
            'user_id' => $request->user()->id,
            'photo' => $request->hasFile('photo')
                ? $images->store($request->file('photo'), 'lost-found', 'public', 'photo')
                : null,
        ]);

        return redirect()->route('lost-found.index')->with('status', 'Item posted.');
    }

    public function updateStatus(Request $request, LostFoundItem $item): RedirectResponse
    {
        abort_unless($item->user_id === $request->user()->id || $request->user()->isAdmin(), 403);
        $validated = $request->validate(['status' => ['required', 'in:lost,found,claimed']]);
        $item->update($validated);

        return back()->with('status', 'Status updated.');
    }
}
