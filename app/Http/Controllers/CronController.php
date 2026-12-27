<?php

namespace App\Http\Controllers;

use App\Support\Maintenance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Runs the nightly clean-up when a host's cron service calls it, for hosts without a
 * server cron (Vercel). Vercel sends "Authorization: Bearer <CRON_SECRET>"; without the
 * right secret, or with none configured, the route doesn't exist.
 */
class CronController extends Controller
{
    public function maintenance(Request $request): JsonResponse
    {
        $secret = (string) config('services.cron.secret');
        abort_if(
            $secret === '' || ! hash_equals('Bearer '.$secret, (string) $request->header('Authorization')),
            404,
        );

        $results = [];
        foreach (Maintenance::COMMANDS as $command => [$arguments]) {
            $results[$command] = Artisan::call($command, $arguments) === 0 ? 'ok' : 'failed';
        }

        return response()->json(['ok' => ! in_array('failed', $results, true), 'commands' => $results]);
    }
}
