<?php

namespace App\Http\Controllers;

use App\Models\GroupMember;
use App\Models\SchoolGroup;
use App\Support\Like;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The clubs directory: groups the school marked as official, with their officers, when they
 * meet and a Join button. Administrators mark a group official in Edit group.
 */
class ClubController extends Controller
{
    public function __invoke(Request $request): View
    {
        $search = trim((string) $request->string('q'));
        $clubs = SchoolGroup::where('is_official', true)
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => Like::contains(Like::contains($q, 'name', $search), 'description', $search, 'or')))
            ->withCount(['members' => fn ($members) => $members->where('group_members.status', 'approved')])
            ->with(['officers', 'owner'])
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();
        $memberships = GroupMember::where('user_id', $request->user()->id)->pluck('status', 'group_id');

        return view('clubs.index', compact('clubs', 'memberships', 'search'));
    }
}
