<?php

use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Support\Branding;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\ComponentAttributeBag;

beforeEach(function () {
    $this->user = User::factory()->create(['status' => 'approved', 'name' => 'Maria Santos']);
});

/*
 * Avatars
 */

test('initials use the first and last name, skipping titles and suffixes', function (string $name, string $initials) {
    expect((new User(['name' => $name]))->initials())->toBe($initials);
})->with([
    ['Maria Santos', 'MS'],
    ['Maria Clara de la Cruz', 'MC'],
    ['Mrs. Letha Veum', 'LV'],
    ['Max Swift DDS', 'MS'],
    ['Price Harvey III', 'PH'],
    ['Cher', 'C'],
    ['élodie martin', 'ÉM'],
    ['   ', '?'],
]);

test('posts and the account button show initials in a coloured circle', function () {
    Post::create(['user_id' => $this->user->id, 'body' => 'Hello', 'visibility' => 'public']);

    $html = $this->actingAs($this->user)->get(route('dashboard'))->assertOk()->getContent();

    expect(substr_count($html, '>MS</span>'))->toBeGreaterThanOrEqual(3); // post, composer, account button
    expect($html)->toMatch('/class="[^"]*bg-(indigo-600|sky-700|teal-700|emerald-700|amber-700|rose-600|fuchsia-700|violet-600)[^"]*text-white[^"]*">MS</');
});

test('each person keeps the same avatar colour', function () {
    $colour = fn () => preg_match('/bg-(indigo-600|sky-700|teal-700|emerald-700|amber-700|rose-600|fuchsia-700|violet-600)/', view('components.avatar', ['user' => $this->user, 'attributes' => new ComponentAttributeBag])->render(), $m) ? $m[0] : null;

    expect($colour())->not->toBeNull()->toBe($colour());
});

test('an uploaded profile photo is shown instead of initials', function () {
    Storage::fake('public');
    $this->actingAs($this->user)->patch(route('profile.update'), [
        'name' => $this->user->name,
        'email' => $this->user->email,
        'avatar' => UploadedFile::fake()->image('me.jpg', 200, 200),
    ])->assertSessionHasNoErrors();
    Post::create(['user_id' => $this->user->id, 'body' => 'Hello', 'visibility' => 'public']);

    $url = Storage::url($this->user->refresh()->avatar);
    $html = $this->get(route('dashboard'))->getContent();

    expect(substr_count($html, 'src="'.$url.'"'))->toBeGreaterThanOrEqual(2)
        ->and($html)->not->toContain('>MS</span>');
    $this->get(route('profile.show', $this->user))->assertSee($url, false);
});

test('comments and search results show avatars', function () {
    $friend = User::factory()->create(['status' => 'approved', 'name' => 'Ken Ito']);
    $post = Post::create(['user_id' => $this->user->id, 'body' => 'Hello', 'visibility' => 'public']);
    $post->comments()->create(['user_id' => $friend->id, 'body' => 'Nice']);

    $this->actingAs($this->user)->get(route('dashboard'))->assertSee('>KI</span>', false);
    $this->get(route('search', ['q' => 'Ken']))->assertSee('>KI</span>', false);
});

test('a newly posted comment comes back rendered with its avatar, safely escaped', function () {
    $post = Post::create(['user_id' => $this->user->id, 'body' => 'Hello', 'visibility' => 'public']);

    $html = $this->actingAs($this->user)
        ->postJson(route('posts.comments.store', $post), ['body' => '<b>bold</b> idea'])
        ->assertCreated()
        ->json('html');

    expect($html)->toContain('>MS</span>')
        ->toContain('&lt;b&gt;bold&lt;/b&gt; idea')
        ->not->toContain('<b>bold</b>')
        ->toContain('data-reply-comment=');
});

/*
 * Contrast: purple and grey text must have a lighter dark-mode colour, and light-mode grey
 * text must not be the faint slate-400.
 */

test('text colours have readable dark-mode variants', function () {
    $problems = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views')));
    foreach ($files as $file) {
        $path = str_replace('\\', '/', $file->getPathname());
        // These pages have no dark theme, so they always render light.
        if (! str_ends_with($path, '.blade.php') || str_ends_with($path, '/welcome.blade.php') || str_contains($path, '/errors/')) {
            continue;
        }
        preg_match_all('/class="([^"]*)"/', file_get_contents($path), $matches);
        foreach ($matches[1] as $classes) {
            if (str_contains($classes, '{{')) {
                continue;
            }
            $tokens = preg_split('/\s+/', $classes);
            $hasDarkText = (bool) preg_grep('/^dark:text-/', $tokens);
            if (! $hasDarkText && array_intersect($tokens, ['text-primary-500', 'text-primary-600', 'text-primary-700', 'text-slate-500'])) {
                $problems[] = basename($path).': '.$classes;
            }
            if (in_array('text-slate-400', $tokens, true) && ! $hasDarkText) {
                $problems[] = basename($path).' (faint in light mode): '.$classes;
            }
        }
    }

    expect($problems)->toBe([]);
});

/*
 * Branding
 */

test('the app is called by its configured name everywhere', function (string $url, bool $signedIn) {
    config(['app.name' => 'Hallway']);
    if ($signedIn) {
        $this->actingAs($this->user);
    }

    $this->get($url)->assertOk()->assertSee('Hallway')->assertDontSee('SchoolConnect');
})->with([
    'landing' => ['/', false],
    'login' => ['/login', false],
    'register' => ['/register', false],
    'terms' => ['/terms', false],
    'feed' => ['/dashboard', true],
]);

test('the school name and logo from admin settings appear in the header', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);

    $this->actingAs($admin)->get(route('dashboard'))->assertDontSee('Lincoln High');

    $this->patch(route('admin.settings.update'), [
        'school_name' => 'Lincoln High',
        'theme_color' => '#4F46E5',
        'logo' => UploadedFile::fake()->image('logo.png', 120, 120),
    ])->assertSessionHasNoErrors();

    $logo = Storage::url(Setting::where('key', 'logo')->value('value'));
    $this->get(route('dashboard'))->assertSee('Lincoln High')->assertSee('src="'.$logo.'"', false);
    $this->post('/logout');
    $this->get('/login')->assertSee('Lincoln High');
});

test('branding falls back to the app name when settings are empty', function () {
    Branding::forget();

    expect(Branding::schoolName())->toBeNull()
        ->and(Branding::logoUrl())->toBeNull()
        ->and(Branding::initial())->toBe(mb_strtoupper(mb_substr(config('app.name'), 0, 1)));
});

test('icons use the size they are given instead of also carrying the default size', function () {
    $sized = Blade::render('<x-icon name="plus" class="h-4 w-4" />');
    $default = Blade::render('<x-icon name="plus" class="text-rose-500" />');

    expect($sized)->toContain('class="shrink-0 h-4 w-4"')->not->toContain('h-5')
        ->and($default)->toContain('h-5 w-5');
});
