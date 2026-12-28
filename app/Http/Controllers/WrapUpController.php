<?php

namespace App\Http\Controllers;

use App\Support\WrapUp;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** "Your year in Hallway": only ever your own. */
class WrapUpController extends Controller
{
    public function __invoke(Request $request, ?int $year = null): View
    {
        $user = $request->user();
        $years = WrapUp::years($user);
        $year ??= WrapUp::inSeason() ? WrapUp::seasonYear() : (int) now()->year;
        abort_unless(in_array($year, $years, true), 404);

        return view('wrap-up.show', ['wrap' => WrapUp::for($user, $year), 'years' => $years]);
    }
}
