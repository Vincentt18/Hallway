<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

test('demo seeder refuses to create sample data in production', function () {
    $application = app();
    $application->detectEnvironment(fn () => 'production');

    try {
        (new DatabaseSeeder())->run();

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

test('administrator creation uses a unique email and sends verification', function () {
    Notification::fake();

    $this->artisan('app:create-admin')
        ->expectsQuestion('Administrator name', 'Production Admin')
        ->expectsQuestion('Administrator email', 'production-admin@example.test')
        ->expectsQuestion('Password (minimum 12 characters)', 'Use-a-long-test-passphrase')
        ->expectsQuestion('Confirm password', 'Use-a-long-test-passphrase')
        ->expectsOutputToContain('A verification link was sent')
        ->assertExitCode(0);

    $admin = \App\Models\User::where('email', 'production-admin@example.test')->firstOrFail();

    expect($admin->role)->toBe('admin')
        ->and($admin->status)->toBe('approved')
        ->and($admin->email_verified_at)->toBeNull();

    Notification::assertSentTo($admin, VerifyEmail::class);
});
