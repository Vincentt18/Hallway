<?php

use App\Http\Middleware\RunMaintenanceOnVisits;
use App\Models\BannedWord;
use App\Models\User;
use App\Providers\AppServiceProvider;
use App\Support\Maintenance;
use Database\Seeders\FirstAdminSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

function ifhRegister(array $overrides = [])
{
    return test()->post(route('register'), [
        'name' => 'Ivy Infinity',
        'email' => 'ivy@example.test',
        'student_id' => 'IF-001',
        'grade' => 'Grade 12',
        'section' => 'B',
        'password' => 'Correct-Horse-Battery-77',
        'password_confirmation' => 'Correct-Horse-Battery-77',
        'terms' => '1',
        ...$overrides,
    ]);
}

test('with email verification off, sign-up sends no email and nobody is asked to confirm', function () {
    config(['hosting.verify_email' => false, 'auth.password_breach_check' => false]);
    Notification::fake();

    ifhRegister()->assertRedirect(route('dashboard', absolute: false));
    $ivy = User::where('email', 'ivy@example.test')->sole();
    Notification::assertNotSentTo($ivy, VerifyEmail::class);
    expect($ivy->email_verified_at)->toBeNull()->and($ivy->hasVerifiedEmail())->toBeTrue();

    // Once approved, the student goes straight in: no "verify your email" page.
    $ivy->update(['status' => 'approved']);
    $this->actingAs($ivy->fresh())->get(route('dashboard'))->assertOk();
    $this->actingAs($ivy->fresh())->get(route('verification.notice'))->assertRedirect(route('dashboard', absolute: false));
});

test('email verification stays on by default', function () {
    config(['auth.password_breach_check' => false]);
    Notification::fake();

    ifhRegister();
    $ivy = User::where('email', 'ivy@example.test')->sole();
    Notification::assertSentTo($ivy, VerifyEmail::class);
    expect($ivy->hasVerifiedEmail())->toBeFalse();
    $ivy->update(['status' => 'approved']);
    $this->actingAs($ivy->fresh())->get(route('dashboard'))->assertRedirect(route('verification.notice'));
});

test('the nightly clean-up runs from the first visit of the day when there is no cron', function () {
    config(['hosting.maintenance_on_visits' => true]);
    Artisan::spy();

    // The test client finishes the request (terminate) like a real server does.
    $this->get(route('login'))->assertOk();
    Artisan::shouldHaveReceived('call')->with('app:prune', [])->once();
    Artisan::shouldHaveReceived('call')->with('media:clean-orphans', [])->once();
    expect(Cache::has(RunMaintenanceOnVisits::CACHE_KEY))->toBeTrue();

    // Later visits the same day don't schedule it again.
    $callbacks = fn () => count((fn () => $this->terminatingCallbacks)->call(app()));
    $before = $callbacks();
    $middleware = new RunMaintenanceOnVisits;
    foreach (range(1, 3) as $visit) {
        $middleware->handle(Request::create('/login'), fn () => response('ok'));
    }
    expect($callbacks())->toBe($before);

    // The next day it runs again.
    $this->travel(25)->hours();
    $middleware->handle(Request::create('/login'), fn () => response('ok'));
    expect($callbacks())->toBe($before + 1);
});

test('visits never run the clean-up unless it is turned on', function () {
    Artisan::spy();
    $this->get(route('login'))->assertOk();
    Artisan::shouldNotHaveReceived('call');
    expect(Cache::has(RunMaintenanceOnVisits::CACHE_KEY))->toBeFalse();
});

test('a failing clean-up command does not stop the others', function () {
    $commands = array_keys(Maintenance::COMMANDS);
    Artisan::shouldReceive('call')->with($commands[0], [])->once()->andThrow(new RuntimeException('boom'));
    foreach (array_slice($commands, 1) as $command) {
        Artisan::shouldReceive('call')->with($command, Maintenance::COMMANDS[$command][0])->once()->andReturn(0);
    }

    RunMaintenanceOnVisits::run();
});

test('FORCE_HTTPS makes every link https, for hosts whose HTTPS PHP cannot see', function () {
    config(['hosting.force_https' => true]);
    (new AppServiceProvider(app()))->boot();

    expect(url('/login'))->toStartWith('https://')
        ->and(route('dashboard'))->toStartWith('https://');
    $this->get(route('login'))->assertSee('https://', false);
});

test('the first admin seeder makes a verified, approved admin and the starter banned words', function () {
    putenv('HALLWAY_ADMIN_EMAIL=head@school.test');
    putenv('HALLWAY_ADMIN_PASSWORD=a-long-admin-password');
    putenv('HALLWAY_ADMIN_NAME=Head Teacher');
    try {
        $this->seed(FirstAdminSeeder::class);
        $this->seed(FirstAdminSeeder::class); // running it twice is harmless
    } finally {
        putenv('HALLWAY_ADMIN_EMAIL');
        putenv('HALLWAY_ADMIN_PASSWORD');
        putenv('HALLWAY_ADMIN_NAME');
    }

    $admin = User::where('email', 'head@school.test')->sole();
    expect($admin->role)->toBe('admin')
        ->and($admin->status)->toBe('approved')
        ->and($admin->name)->toBe('Head Teacher')
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Hash::check('a-long-admin-password', $admin->password))->toBeTrue()
        ->and(BannedWord::pluck('word')->sort()->values()->all())->toBe(collect(FirstAdminSeeder::BANNED_WORDS)->sort()->values()->all());

    $this->post(route('login'), ['email' => 'head@school.test', 'password' => 'a-long-admin-password']);
    $this->get(route('admin.dashboard'))->assertOk();
});

test('the first admin seeder refuses a missing email or a short password', function () {
    putenv('HALLWAY_ADMIN_EMAIL=not-an-email');
    putenv('HALLWAY_ADMIN_PASSWORD=short');
    try {
        expect(fn () => $this->seed(FirstAdminSeeder::class))->toThrow(InvalidArgumentException::class);
    } finally {
        putenv('HALLWAY_ADMIN_EMAIL');
        putenv('HALLWAY_ADMIN_PASSWORD');
    }
    expect(User::count())->toBe(0);
});

test('the InfinityFree build is wired up and its output is never committed or deployed', function () {
    $composer = json_decode(file_get_contents(base_path('composer.json')), true);
    expect($composer['scripts']['build:infinityfree'])->toContain('@php scripts/build-infinityfree.php')
        ->and(file_get_contents(base_path('.gitignore')))->toContain("/dist\n")
        ->and(file_get_contents(base_path('.vercelignore')))->toContain("/dist\n")
        ->and(is_file(base_path('docs/DEPLOY-INFINITYFREE.md')))->toBeTrue();

    $script = file_get_contents(base_path('scripts/build-infinityfree.php'));
    expect($script)
        ->toContain('RewriteRule ^storage/(.*)$ /storage/app/public/$1 [END]')
        ->toContain('RewriteRule (.*) /public/$1 [L]')
        ->toContain('composer remove league/flysystem-aws-s3-v3')
        ->toContain('MAX_PHP_FILE_BYTES')
        ->toContain('EMAIL_VERIFICATION=false')
        ->toContain('MAINTENANCE_ON_VISITS=true');
    exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg(base_path('scripts/build-infinityfree.php')), $output, $code);
    expect($code)->toBe(0);
});
