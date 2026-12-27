<?php

/*
 * Switches for hosts with fewer features than a normal server, such as InfinityFree's free
 * plan (no email service, no cron). The defaults suit a normal server and Vercel.
 */
return [

    // Ask new accounts to confirm their email address. Turn this off on a host that can't
    // send email (InfinityFree without an SMTP service), or nobody could finish signing up.
    'verify_email' => (bool) env('EMAIL_VERIFICATION', true),

    // Run the nightly clean-up (App\Support\Maintenance) from ordinary visits, at most once a
    // day, on hosts with no cron. It runs after the visitor's page has been sent.
    'maintenance_on_visits' => (bool) env('MAINTENANCE_ON_VISITS', false),

    // Build every link with https://, for hosts whose HTTPS isn't visible to PHP (the page
    // would otherwise load its styles over http and the browser would block them).
    'force_https' => (bool) env('FORCE_HTTPS', false),

];
