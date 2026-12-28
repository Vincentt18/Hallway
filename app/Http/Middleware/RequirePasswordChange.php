<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Someone signed in with a temporary password from an administrator can only choose a new
 * password (or sign out) until they have.
 */
class RequirePasswordChange
{
    private const ALLOWED = ['password.required', 'password.required.update', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->must_change_password || $request->routeIs(...self::ALLOWED)) {
            return $next($request);
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'Choose a new password first.'], 403)
            : redirect()->route('password.required');
    }
}
