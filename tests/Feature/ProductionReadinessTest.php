<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

test('demo seeder refuses to create sample data in production', function () {
    $application = app();
    $application->detectEnvironment(fn () => 'production');

    try {
        (new DatabaseSeeder)->run();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('school_rosters', 0);
    } finally {
        $application->detectEnvironment(fn () => 'testing');
    }
});

test('registration is throttled after five requests per minute', function () {
    RateLimiter::clear('register|127.0.0.1');

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('register'), [])->assertSessionHasErrors();
    }

    $this->post(route('register'), [])
        ->assertTooManyRequests();
});

test('responses include baseline browser security headers', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

test('hsts is sent over https', function () {
    $this->get(str_replace('http://', 'https://', route('login')))
        ->assertOk()
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
});

test('hsts is not sent over plain http', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertHeaderMissing('Strict-Transport-Security');
});

test('administrator creation marks the admin verified so they cannot be locked out', function () {
    Notification::fake();

    $this->artisan('app:create-admin')
        ->expectsQuestion('Administrator name', 'Production Admin')
        ->expectsQuestion('Administrator email', 'production-admin@example.test')
        ->expectsQuestion('Password (minimum 12 characters)', 'Use-a-long-test-passphrase')
        ->expectsQuestion('Confirm password', 'Use-a-long-test-passphrase')
        ->expectsOutputToContain('You can sign in now')
        ->assertExitCode(0);

    $admin = User::where('email', 'production-admin@example.test')->firstOrFail();

    expect($admin->role)->toBe('admin')
        ->and($admin->status)->toBe('approved')
        ->and($admin->email_verified_at)->not->toBeNull();

    Notification::assertNotSentTo($admin, VerifyEmail::class);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk();
});
