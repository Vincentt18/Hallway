<?php

use App\Models\User;

test('the tab icon files exist and are real images', function () {
    $ico = file_get_contents(public_path('favicon.ico'));
    expect(strlen($ico))->toBeGreaterThan(1000)
        ->and(substr($ico, 0, 4))->toBe("\x00\x00\x01\x00")          // ICO header
        ->and(unpack('v', substr($ico, 4, 2))[1])->toBe(3);           // 16, 32 and 48 px

    foreach (['favicon.png' => 192, 'apple-touch-icon.png' => 180] as $file => $size) {
        [$width, $height] = getimagesize(public_path($file));
        expect([$width, $height])->toBe([$size, $size]);
    }
});

test('every kind of page links the tab icon', function () {
    $links = ['rel="icon" href="'.asset('favicon.ico'), 'rel="apple-touch-icon"'];

    $this->get('/')->assertSee($links, false);
    $this->get(route('login'))->assertSee($links, false);
    $this->get('/no-such-page')->assertNotFound()->assertSee($links, false);
    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertSee($links, false);
});
