<?php

use App\Models\Conversation;
use App\Models\GroupFile;
use App\Models\GroupMember;
use App\Models\Message;
use App\Models\SchoolGroup;
use App\Models\User;
use App\Support\ImageMetadataStripper;
use App\Support\ImageSanitizer;
use App\Support\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Point uploads at two fake buckets, as on Vercel, with recognisable link addresses. */
function vclUseBuckets(): void
{
    config([
        'filesystems.media.public' => 's3',
        'filesystems.media.private' => 's3-private',
        'filesystems.disks.s3.url' => 'https://media.example.com',
    ]);
    Storage::fake('s3', ['url' => 'https://media.example.com']);
    Storage::fake('s3-private');
    Storage::disk('s3-private')->buildTemporaryUrlsUsing(
        fn (string $path, $expiration, array $options) => 'https://private.example.com/'.$path.($options ? '?'.http_build_query($options) : ''),
    );
}

function vclGroupWith(User $owner, User $member): SchoolGroup
{
    $group = SchoolGroup::create(['owner_id' => $owner->id, 'name' => 'Science Club', 'type' => 'club']);
    GroupMember::create(['group_id' => $group->id, 'user_id' => $owner->id, 'role' => 'owner', 'status' => 'approved']);
    GroupMember::create(['group_id' => $group->id, 'user_id' => $member->id, 'role' => 'member', 'status' => 'approved']);

    return $group;
}

/** A JPEG with an EXIF block (rotation 6 and a camera make), a comment and data after its end. */
function vclDirtyJpeg(): string
{
    $image = imagecreatetruecolor(40, 20);
    ob_start();
    imagejpeg($image);
    $jpeg = (string) ob_get_clean();

    $tiff = "MM\x00\x2A".pack('N', 8).pack('n', 2)
        .pack('nnN', 0x0112, 3, 1).pack('n', 6)."\x00\x00"
        .pack('nnN', 0x010F, 2, 4)."GPS\x00"
        .pack('N', 0);
    $exif = "Exif\x00\x00".$tiff;

    return "\xFF\xD8"
        ."\xFF\xE1".pack('n', strlen($exif) + 2).$exif
        ."\xFF\xFE".pack('n', 14).'SECRET-WHERE'
        .substr($jpeg, 2)
        .'TRAILER-SECRET';
}

test('uploads go to the configured buckets and public ones link to the bucket', function () {
    vclUseBuckets();
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('profile.update'), [
        'name' => $user->name,
        'email' => $user->email,
        'avatar' => UploadedFile::fake()->image('me.jpg', 50, 50),
    ])->assertSessionHasNoErrors();

    $avatar = $user->fresh()->avatar;
    expect(Storage::disk('s3')->exists($avatar))->toBeTrue()
        ->and(Storage::disk('public')->allFiles())->toBeEmpty()
        ->and(Media::url($avatar))->toBe("https://media.example.com/{$avatar}");

    $this->get(route('profile.show', $user))->assertSee("https://media.example.com/{$avatar}", false);
});

test('on this server, public files keep their relative /storage links', function () {
    expect(Media::url('avatars/a.jpg'))->toBe('/storage/avatars/a.jpg')
        ->and(Media::url(null))->toBeNull()
        ->and(Media::imageOrigins())->toBe([]);
});

test('private files in a bucket are handed out as short-lived links after the usual checks', function () {
    vclUseBuckets();
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $stranger = User::factory()->create();

    $conversation = Conversation::create(['type' => 'direct']);
    $conversation->users()->attach([$owner->id, $member->id]);
    $message = Message::create([
        'conversation_id' => $conversation->id,
        'sender_id' => $owner->id,
        'body' => 'Look',
        'image' => 'messages/look.jpg',
    ]);
    Storage::disk('s3-private')->put('messages/look.jpg', 'pixels');

    $this->actingAs($stranger)->get(route('messages.image', $message))->assertForbidden();
    $this->actingAs($member)->get(route('messages.image', $message))
        ->assertRedirect('https://private.example.com/messages/look.jpg');

    $file = GroupFile::create([
        'group_id' => vclGroupWith($owner, $member)->id,
        'uploaded_by' => $owner->id,
        'name' => 'Club notes.pdf',
        'path' => 'group-files/notes.pdf',
        'mime_type' => 'application/pdf',
        'size' => 5,
    ]);
    Storage::disk('s3-private')->put($file->path, 'notes');

    $this->actingAs($stranger)->get(route('groups.files.download', $file))->assertForbidden();
    $location = $this->actingAs($member)->get(route('groups.files.download', $file))
        ->assertRedirect()->headers->get('Location');

    expect($location)->toStartWith('https://private.example.com/group-files/notes.pdf?')
        ->and(urldecode($location))->toContain('attachment; filename="Club notes.pdf"');

    Storage::disk('s3-private')->delete($file->path);
    $this->actingAs($member)->get(route('groups.files.download', $file))->assertNotFound();
});

test('pictures from the buckets are allowed by the content security policy', function () {
    vclUseBuckets();

    $policy = $this->actingAs(User::factory()->create())->get(route('dashboard'))
        ->headers->get('Content-Security-Policy');

    expect($policy)->toContain("img-src 'self' data: blob: https://media.example.com https://private.example.com;");
});

test('with a request limit, uploads that add up to too much are refused and the page says so', function () {
    Storage::fake('public');
    Storage::fake('local');
    $user = User::factory()->create();
    $photos = fn () => [
        UploadedFile::fake()->image('a.jpg')->size(1500),
        UploadedFile::fake()->image('b.jpg')->size(1500),
        UploadedFile::fake()->image('c.jpg')->size(1500),
    ];

    $this->actingAs($user)
        ->post(route('posts.store'), ['body' => 'Trip', 'visibility' => 'public', 'images' => $photos()])
        ->assertSessionDoesntHaveErrors('images');

    config(['uploads.request_kb' => 4096]);
    $this->actingAs($user)
        ->post(route('posts.store'), ['body' => 'Trip', 'visibility' => 'public', 'images' => $photos()])
        ->assertSessionHasErrors(['images' => 'These files add up to more than 4 MB. Please choose fewer or smaller ones.']);

    $member = User::factory()->create();
    $group = vclGroupWith($user, $member);
    $this->actingAs($member)
        ->post(route('groups.files.store', $group), ['file' => UploadedFile::fake()->create('big.pdf', 5000, 'application/pdf')])
        ->assertSessionHasErrors('file');

    $this->actingAs($member)->get(route('groups.show', $group))
        ->assertSee('<meta name="upload-limit-kb" content="4096">', false)
        ->assertSee('data-max-kb="4096"', false)
        ->assertSee('up to 4 MB.');
});

test('without a request limit, group files may be 10 MB and no limit is sent to the browser', function () {
    Storage::fake('local');
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $group = vclGroupWith($owner, $member);

    $this->actingAs($member)
        ->post(route('groups.files.store', $group), ['file' => UploadedFile::fake()->create('big.pdf', 5000, 'application/pdf')])
        ->assertSessionHasNoErrors();

    $this->actingAs($member)->get(route('groups.show', $group))
        ->assertDontSee('upload-limit-kb', false)
        ->assertSee('up to 10 MB.');
});

test('the nightly clean-up runs only for a caller with the cron secret', function () {
    $this->get('/cron/maintenance')->assertNotFound();

    config(['services.cron.secret' => 'right-secret']);
    $this->get('/cron/maintenance')->assertNotFound();
    $this->get('/cron/maintenance', ['Authorization' => 'Bearer wrong-secret'])->assertNotFound();

    $this->get('/cron/maintenance', ['Authorization' => 'Bearer right-secret'])
        ->assertOk()
        ->assertJson([
            'ok' => true,
            'commands' => ['app:prune' => 'ok', 'auth:clear-resets' => 'ok', 'queue:prune-failed' => 'ok'],
        ])
        ->assertCookieMissing(config('session.cookie'));
});

test('without GD, metadata is cut out of photos and a JPEG keeps only its rotation', function () {
    $stripper = new ImageMetadataStripper;
    $exifOf = fn (string $bytes) => @exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes)) ?: [];

    $dirty = vclDirtyJpeg();
    expect($exifOf($dirty))->toHaveKey('Make');

    $clean = $stripper->strip($dirty, IMAGETYPE_JPEG);
    expect($clean)->not->toContain('SECRET')
        ->and($exifOf($clean))->not->toHaveKey('Make')
        ->and($exifOf($clean)['Orientation'] ?? null)->toBe(6)
        ->and(imagecreatefromstring($clean))->toBeInstanceOf(GdImage::class);

    $image = imagecreatetruecolor(40, 20);
    ob_start();
    imagepng($image);
    $png = (string) ob_get_clean();
    $text = 'tEXt'."Comment\x00SECRET";
    $dirtyPng = substr($png, 0, 33).pack('N', strlen($text) - 4).$text.pack('N', crc32($text)).substr($png, 33);
    expect($stripper->strip($dirtyPng, IMAGETYPE_PNG))->toBe($png);

    ob_start();
    imagewebp($image);
    $webp = (string) ob_get_clean();
    $body = 'VP8X'.pack('V', 10).chr(0x08)."\x00\x00\x00".substr(pack('V', 39), 0, 3).substr(pack('V', 19), 0, 3)
        .substr($webp, 12)
        .'EXIF'.pack('V', 7)."SECRET!\x00";
    $cleanWebp = $stripper->strip('RIFF'.pack('V', 4 + strlen($body)).'WEBP'.$body, IMAGETYPE_WEBP);
    expect($cleanWebp)->not->toContain('SECRET')
        ->and(ord($cleanWebp[20]) & 0x08)->toBe(0)
        ->and(unpack('V', substr($cleanWebp, 4, 4))[1])->toBe(strlen($cleanWebp) - 8)
        ->and(imagecreatefromstring($cleanWebp))->toBeInstanceOf(GdImage::class);

    $withoutGd = new class extends ImageSanitizer
    {
        protected function gdAvailable(): bool
        {
            return false;
        }
    };
    [$bytes, $extension] = $withoutGd->clean($dirty);
    expect($extension)->toBe('jpg')->and($bytes)->toBe($clean);

    expect(fn () => $withoutGd->clean('not an image'))->toThrow(RuntimeException::class);
});

test('the Vercel files route requests to Laravel, run the clean-up and never upload secrets', function () {
    $vercel = json_decode((string) file_get_contents(base_path('vercel.json')), true, flags: JSON_THROW_ON_ERROR);

    expect($vercel['functions']['api/index.php']['runtime'])->toStartWith('vercel-php@')
        ->and($vercel['crons'][0]['path'])->toBe('/cron/maintenance')
        ->and($vercel['env'])->toMatchArray([
            'MEDIA_PUBLIC_DISK' => 's3',
            'MEDIA_PRIVATE_DISK' => 's3-private',
            'UPLOAD_REQUEST_KB' => '4096',
            'QUEUE_CONNECTION' => 'sync',
            'LOG_CHANNEL' => 'stderr',
        ])
        ->and($vercel['env'])->not->toHaveKeys(['APP_KEY', 'DB_PASSWORD', 'AWS_SECRET_ACCESS_KEY', 'CRON_SECRET'])
        ->and(file_get_contents(base_path('api/index.php')))->toContain("require __DIR__.'/../public/index.php';");

    $ignored = array_map('trim', file(base_path('.vercelignore')));
    expect($ignored)->toContain('/.env', '/database/*.sqlite', '/vendor', '/node_modules', '/storage/app/*');
});
