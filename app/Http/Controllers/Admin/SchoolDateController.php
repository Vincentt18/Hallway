<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SchoolDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Holidays, exam weeks and days without classes, added by administrators to the school calendar. */
class SchoolDateController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'kind' => ['required', Rule::in(array_keys(SchoolDate::KINDS))],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on', 'before_or_equal:'.Carbon::parse($request->input('starts_on', 'today'))->addDays(120)->toDateString()],
        ], [
            'title.required' => 'Give the date a name, like “Christmas break”.',
            'ends_on.after_or_equal' => 'The last day can\'t be before the first day.',
            'ends_on.before_or_equal' => 'A school date can last up to 120 days.',
        ]);
        $date = SchoolDate::create([...$validated, 'created_by' => $request->user()->id]);
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'added_school_date',
            'subject_type' => SchoolDate::class,
            'subject_id' => $date->id,
            'metadata' => ['title' => $date->title],
        ]);

        return redirect()->route('events.index', ['month' => $date->starts_on->format('Y-m')])
            ->with('status', 'Added “'.$date->title.'” to the school calendar.');
    }

    public function destroy(Request $request, SchoolDate $date): RedirectResponse
    {
        $date->delete();
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'deleted_school_date',
            'subject_type' => SchoolDate::class,
            'subject_id' => $date->id,
            'metadata' => ['title' => $date->title],
        ]);

        return redirect()->route('events.index', ['month' => $date->starts_on->format('Y-m')])
            ->with('status', 'Removed “'.$date->title.'” from the school calendar.');
    }
}
