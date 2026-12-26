<?php

use Illuminate\Support\Facades\Schedule;

/*
 * Scheduled maintenance. These only run if the server's cron calls the scheduler every
 * minute: * * * * * cd /var/www/hallway && php artisan schedule:run >> /dev/null 2>&1
 */

// Old notifications and activity logs.
Schedule::command('app:prune')->dailyAt('03:00')->withoutOverlapping();

// Expired password reset links.
Schedule::command('auth:clear-resets')->dailyAt('03:10');

// Failed background jobs older than 30 days.
Schedule::command('queue:prune-failed', ['--hours' => 720])->dailyAt('03:20');
