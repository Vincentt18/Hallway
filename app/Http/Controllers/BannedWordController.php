<?php

namespace App\Http\Controllers;

use App\Models\BannedWord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BannedWordController extends Controller
{
    public function index(): View
    {
        $words = BannedWord::latest()->paginate(20);

        return view('admin.banned-words', compact('words'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'word' => ['required', 'string', 'max:100', 'unique:banned_words,word'],
            'severity' => ['required', 'in:warn,block'],
        ]);
        BannedWord::create($validated);
        BannedWord::forgetCache();

        return back()->with('status', 'Bad word added.');
    }

    public function destroy(BannedWord $word): RedirectResponse
    {
        $word->delete();
        BannedWord::forgetCache();

        return back()->with('status', 'Bad word removed.');
    }
}
