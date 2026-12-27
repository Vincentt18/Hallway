<?php

namespace App\Http\Controllers;

use App\View\Composers\NavigationComposer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The unread counts, fetched now and then by resources/js/badges.js while a page is open. */
class BadgeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        return response()
            ->json(NavigationComposer::counts($request->user()))
            ->header('Cache-Control', 'no-store, private');
    }
}
