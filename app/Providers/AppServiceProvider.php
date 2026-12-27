<?php

namespace App\Providers;

use App\Support\MailBudget;
use App\Support\MediaCleanup;
use App\View\Composers\NavigationComposer;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.trusted_proxies') !== null) {
            TrustProxies::at(config('app.trusted_proxies'));
        }

        // Hosts whose HTTPS PHP can't see (InfinityFree): build links with https:// anyway.
        if (config('hosting.force_https')) {
            URL::forceScheme('https');
        }

        // Count every email sent, to stay under the email service's daily limit.
        Event::listen(MessageSent::class, fn (MessageSent $event) => MailBudget::record($event->data['__laravel_notification'] ?? null));

        // Deleting content also deletes its photos and files.
        MediaCleanup::register();

        // Sidebar, phone bottom bar and phone menu share one list of sections.
        View::composer('layouts.app', NavigationComposer::class);

        // Used by registration, password reset and password change. Length is what makes
        // a password strong; known-leaked passwords are refused when the breach check is on.
        // The cap stops bcrypt from silently ignoring everything after 72 bytes.
        Password::defaults(function () {
            $rule = Password::min(10)->max(72);

            return config('auth.password_breach_check') ? $rule->uncompromised() : $rule;
        });
    }
}
