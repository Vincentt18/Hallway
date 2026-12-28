<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUserApproved;
use App\Http\Middleware\RecordLastActive;
use App\Http\Middleware\RequirePasswordChange;
use App\Http\Middleware\RunMaintenanceOnVisits;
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
        // Ends every other session (and "remember me" login) of a user whose password
        // changes, so a password change or reset locks out anyone who had the old one.
        $middleware->web(append: [AuthenticateSession::class, RequirePasswordChange::class, RecordLastActive::class, RunMaintenanceOnVisits::class]);
        $middleware->alias([
            'approved' => EnsureUserApproved::class,
            'role' => EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
