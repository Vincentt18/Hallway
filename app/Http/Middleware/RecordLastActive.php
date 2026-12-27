<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Notes when a signed-in person last used Hallway, for "active this week" on the admin
 * dashboard. Written at most every 15 minutes per person, without touching updated_at.
 */
class RecordLastActive
{
    private const EVERY_MINUTES = 15;

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && (! $user->last_active_at || $user->last_active_at->lt(now()->subMinutes(self::EVERY_MINUTES)))) {
            DB::table('users')->where('id', $user->id)->update(['last_active_at' => now()]);
            $user->setAttribute('last_active_at', now())->syncOriginalAttribute('last_active_at');
        }

        return $next($request);
    }
}
