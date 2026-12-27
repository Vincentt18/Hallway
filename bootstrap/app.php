<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUserApproved;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::group([], base_path('routes/cron.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(AddSecurityHeaders::class);
        // Behind a host's proxy (Vercel, a load balancer), trust its X-Forwarded-* headers so
        // links use https and rate limits see the visitor's address. TRUSTED_PROXIES=* or a
        // comma-separated list; unset on a plain server.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
        // Ends every other session (and "remember me" login) of a user whose password
        // changes, so a password change or reset locks out anyone who had the old one.
        $middleware->web(append: [AuthenticateSession::class]);
        $middleware->alias([
            'approved' => EnsureUserApproved::class,
            'role' => EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
