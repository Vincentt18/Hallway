<?php

namespace App\Http\Middleware;

use App\Support\Maintenance;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * For hosts without cron (InfinityFree): the first visit of each day runs the nightly
 * clean-up, after its page has been sent. Off unless MAINTENANCE_ON_VISITS=true.
 */
class RunMaintenanceOnVisits
{
    public const CACHE_KEY = 'maintenance:last-visit-run';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Cache::add only succeeds for one request per day, however many arrive at once.
        if (config('hosting.maintenance_on_visits') && Cache::add(self::CACHE_KEY, now()->toIso8601String(), now()->addDay())) {
            app()->terminating(fn () => self::run());
        }

        return $response;
    }

    public static function run(): void
    {
        foreach (Maintenance::COMMANDS as $command => [$arguments]) {
            try {
                Artisan::call($command, $arguments);
            } catch (Throwable $e) {
                Log::warning("Maintenance command {$command} failed: ".$e->getMessage());
            }
        }
    }
}
