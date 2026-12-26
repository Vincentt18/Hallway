<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;

/*
 * Signing out other devices: each "device" is a saved session. Between requests the auth
 * guard is reset so that, as on a real server, the user is loaded fresh from the database.
 */

beforeEach(function () {
    $this->user = User::factory()->create(['status' => 'approved']);

    // Device A signs in and makes one request, so its session records the password hash.
    $this->post('/login', ['email' => $this->user->email, 'password' => 'password'])->assertRedirect();
    $this->get('/dashboard')->assertOk();
    $this->deviceA = session()->all();
    $this->newRequest = function (?array $session = null) {
        Auth::forgetGuards();
        $this->flushSession();
        if ($session !== null) {
            $this->withSession($session);
        }

        return $this;
    };
});

test('changing the password signs out other devices but not this one', function () {
    // Device B signs in separately and changes the password.
    ($this->newRequest)();
    $this->post('/login', ['email' => $this->user->email, 'password' => 'password']);
    $this->get('/dashboard')->assertOk();
    $this->put('/password', [
        'current_password' => 'password',
        'password' => 'brand-new-secret',
        'password_confirmation' => 'brand-new-secret',
    ])->assertSessionHasNoErrors();
    $deviceB = session()->all();

    ($this->newRequest)($deviceB)->get('/dashboard')->assertOk();
    ($this->newRequest)($this->deviceA)->get('/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();
});

test('resetting a forgotten password signs out every device', function () {
    $token = Password::createToken($this->user);

    ($this->newRequest)()->post('/reset-password', [
        'token' => $token,
        'email' => $this->user->email,
        'password' => 'brand-new-secret',
        'password_confirmation' => 'brand-new-secret',
    ])->assertSessionHasNoErrors();

    ($this->newRequest)($this->deviceA)->get('/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();
});

test('a "remember me" login stops working once the password changes', function () {
    ($this->newRequest)();
    $login = $this->post('/login', ['email' => $this->user->email, 'password' => 'password', 'remember' => 'on']);
    $recaller = Auth::guard()->getRecallerName();
    $cookie = $login->getCookie($recaller)->getValue();

    // A browser whose session expired but still has the cookie gets back in...
    ($this->newRequest)()->withCookie($recaller, $cookie)->get('/dashboard')->assertOk();

    // ...until the password is changed elsewhere.
    $this->user->forceFill(['password' => Hash::make('brand-new-secret')])->save();
    ($this->newRequest)()->withCookie($recaller, $cookie)->get('/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();
});

test('the session survives requests when nothing changes', function () {
    ($this->newRequest)($this->deviceA)->get('/dashboard')->assertOk();
    ($this->newRequest)($this->deviceA)->get('/profile')->assertOk();
});

/*
 * Password rules.
 */

function register(string $password): TestResponse
{
    Auth::forgetGuards();

    return test()->flushSession()->post('/register', [
        'name' => 'New Student',
        'email' => 'new'.uniqid().'@example.com',
        'password' => $password,
        'password_confirmation' => $password,
        'terms' => '1',
    ]);
}

test('new passwords need at least 10 characters', function () {
    register('ninechars')->assertSessionHasErrors('password');
    register('tenchars!!')->assertSessionHasNoErrors();
});

test('new passwords over 72 characters are refused', function () {
    register(str_repeat('a', 73))->assertSessionHasErrors('password');
});

test('password changes follow the same rules', function () {
    $this->put('/password', [
        'current_password' => 'password',
        'password' => 'short',
        'password_confirmation' => 'short',
    ])->assertSessionHasErrorsIn('updatePassword', 'password');
});

test('the forms explain the rule', function (string $url, bool $signedIn) {
    if (! $signedIn) {
        Auth::logout();
    }

    $this->get($url)->assertOk()->assertSee('At least 10 characters')->assertSee('minlength="10"', false);
})->with([
    'register' => ['/register', false],
    'profile' => ['/profile', true],
]);

test('leaked passwords are refused when the breach check is on', function () {
    config(['auth.password_breach_check' => true]);
    $hash = strtoupper(sha1('correct-horse-battery'));
    Http::fake(['api.pwnedpasswords.com/range/'.substr($hash, 0, 5) => Http::response(substr($hash, 5).":42\r\n0000000000000000000000000000000000A:1")]);

    register('correct-horse-battery')->assertSessionHasErrors('password');

    // Only the first five characters of the hash leave the server.
    Http::assertSent(fn ($request) => $request->url() === 'https://api.pwnedpasswords.com/range/'.substr($hash, 0, 5));
});

test('passwords not in any breach are accepted', function () {
    config(['auth.password_breach_check' => true]);
    Http::fake(['api.pwnedpasswords.com/*' => Http::response("0000000000000000000000000000000000A:1\r\n")]);

    register('a-unique-phrase-for-hallway')->assertSessionHasNoErrors();
});

test('if the breach check service is down, registration still works', function () {
    config(['auth.password_breach_check' => true]);
    Http::fake(['api.pwnedpasswords.com/*' => Http::response('', 503)]);

    register('a-unique-phrase-for-hallway')->assertSessionHasNoErrors();
});

test('the breach check is off by default outside production', function () {
    Http::fake();

    register('correct-horse-battery')->assertSessionHasNoErrors();
    Http::assertNothingSent();
});
