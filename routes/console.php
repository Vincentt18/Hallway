<?php

use App\Support\Maintenance;
use Illuminate\Support\Facades\Schedule;

/*
 * Scheduled maintenance, listed in App\Support\Maintenance. These only run if the server's
 * cron calls the scheduler every minute:
 * * * * * * cd /var/www/hallway && php artisan schedule:run >> /dev/null 2>&1
 * (On Vercel, vercel.json's cron calls /cron/maintenance instead.)
 */
foreach (Maintenance::COMMANDS as $command => [$arguments, $time]) {
    Schedule::command($command, $arguments)->dailyAt($time)->withoutOverlapping();
}
