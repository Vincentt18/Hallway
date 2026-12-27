<?php

use App\Http\Controllers\CronController;
use Illuminate\Support\Facades\Route;

// Called by Vercel Cron (see vercel.json). Kept out of the web group: no session or cookies.
Route::get('/cron/maintenance', [CronController::class, 'maintenance'])
    ->middleware('throttle:10,1')
    ->name('cron.maintenance');
