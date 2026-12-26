<?php

use App\Models\Conversation;
use App\Models\GroupFile;
use App\Models\PostImage;
use App\Models\SchoolGroup;
use App\Models\User;
use App\Support\ImageSanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
 * Uploaded photos must not keep their EXIF metadata, which on phones includes the GPS
 * position where the photo was taken.
 */

/**
 * A 40×20 JPEG carrying EXIF: orientation 6 (rotate 90° clockwise), a description that
 * stands in for private data, and a GPS block.
 */
function jpegWithLocation(int $width = 40, int $height = 20): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, imagecolorallocate($image, 200, 30, 30));
    ob_start();
    imagejpeg($image);
    $jpeg = ob_get_clean();

    $entry = fn (int $tag, int $type, int $count, string $value) => pack('vvV', $tag, $type, $count).str_pad($value, 4, "\0");
    $description = "SECRET-LOCATION\0";
    $tiff = 'II'.pack('vV', 42, 8)
        .pack('v', 3)
        .$entry(0x010E, 2, strlen($description), pack('V', 50))   // ImageDescription, stored at 50
        .$entry(0x0112, 3, 1, pack('v', 6))                         // Orientation
        .$entry(0x8825, 4, 1, pack('V', 66))                        // GPS IFD at 66
        .pack('V', 0)
        .$description
        .pack('v', 1).$entry(0x0001, 2, 2, "N\0").pack('V', 0);    // GPSLatitudeRef

    $app1 = "Exif\0\0".$tiff;

    return substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($app1) + 2).$app1.substr($jpeg, 2);
}

function pngOfSize(int $width, int $height): string
{
    $image = imagecreatetruecolor($width, $height);
    ob_start();
    imagepng($image);

    return ob_get_clean();
}

function expectNoMetadata(string $bytes): void
{
    expect($bytes)->not->toContain('SECRET-LOCATION')->not->toContain('Exif');
    $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes));
    expect($exif['GPSLatitudeRef'] ?? null)->toBeNull();
}

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
    $this->user = User::factory()->create(['status' => 'approved']);
});

test('the test photo really carries location data', function () {
    $exif = exif_read_data('data://image/jpeg;base64,'.base64_encode(jpegWithLocation()));

    expect($exif['GPSLatitudeRef'])->toBe('N')
        ->and($exif['Orientation'])->toBe(6)
        ->and($exif['ImageDescription'])->toBe('SECRET-LOCATION');
});

test('post photos are stored without metadata and the right way up', function (string $visibility, string $disk) {
    $this->actingAs($this->user)->post(route('posts.store'), [
        'body' => 'Field trip',
        'visibility' => $visibility,
        'images' => [UploadedFile::fake()->createWithContent('trip.jpg', jpegWithLocation())],
    ])->assertSessionHasNoErrors();

    $stored = Storage::disk($disk)->get(PostImage::sole()->path);
    expectNoMetadata($stored);
    // Orientation 6 was applied to the pixels: the 40×20 photo is now 20 wide, 40 tall.
    expect(array_slice(getimagesizefromstring($stored), 0, 2))->toBe([20, 40]);
})->with([
    'public post' => ['public', 'public'],
    'friends-only post' => ['friends', 'local'],
]);

test('avatars and covers are stored without metadata', function () {
    $this->actingAs($this->user)->patch(route('profile.update'), [
        'name' => $this->user->name,
        'email' => $this->user->email,
        'avatar' => UploadedFile::fake()->createWithContent('me.jpg', jpegWithLocation()),
        'cover' => UploadedFile::fake()->createWithContent('cover.jpg', jpegWithLocation()),
    ])->assertSessionHasNoErrors();

    $this->user->refresh();
    expectNoMetadata(Storage::disk('public')->get($this->user->avatar));
    expectNoMetadata(Storage::disk('public')->get($this->user->cover));
});

test('chat images are stored without metadata', function () {
    $friend = User::factory()->create(['status' => 'approved']);
    $conversation = Conversation::create(['type' => 'direct']);
    $conversation->users()->attach([$this->user->id, $friend->id]);

    $this->actingAs($this->user)->post(route('messages.store', $conversation), [
        'image' => UploadedFile::fake()->createWithContent('pic.jpg', jpegWithLocation()),
    ])->assertCreated();

    expectNoMetadata(Storage::disk('local')->get($conversation->messages()->sole()->image));
});

test('photos shared as group files lose their metadata but keep their full size', function () {
    $group = SchoolGroup::create(['owner_id' => $this->user->id, 'name' => 'Art', 'type' => 'club', 'is_private' => false]);
    $group->members()->attach($this->user->id, ['role' => 'owner', 'status' => 'approved']);

    $this->actingAs($this->user)->post(route('groups.files.store', $group), [
        'file' => UploadedFile::fake()->createWithContent('scan.jpg', jpegWithLocation(3000, 100)),
    ])->assertSessionHasNoErrors();

    $file = GroupFile::sole();
    $stored = Storage::disk('local')->get($file->path);
    expectNoMetadata($stored);
    expect(array_slice(getimagesizefromstring($stored), 0, 2))->toBe([100, 3000])
        ->and($file->size)->toBe(strlen($stored));
});

test('documents shared as group files are stored unchanged', function () {
    $group = SchoolGroup::create(['owner_id' => $this->user->id, 'name' => 'Art', 'type' => 'club', 'is_private' => false]);
    $group->members()->attach($this->user->id, ['role' => 'owner', 'status' => 'approved']);
    $pdf = "%PDF-1.4\n%test document\n";

    $this->actingAs($this->user)->post(route('groups.files.store', $group), [
        'file' => UploadedFile::fake()->createWithContent('notes.pdf', $pdf),
    ])->assertSessionHasNoErrors();

    expect(Storage::disk('local')->get(GroupFile::sole()->path))->toBe($pdf);
});

test('very large photos are scaled down for display', function () {
    [$bytes, $extension] = app(ImageSanitizer::class)->clean(pngOfSize(3000, 1000));

    expect($extension)->toBe('png')
        ->and(array_slice(getimagesizefromstring($bytes), 0, 2))->toBe([2560, 853]);
});

test('images that cannot be read safely are refused', function (string $bytes) {
    app(ImageSanitizer::class)->clean($bytes);
})->with([
    'not an image' => ['plain text'],
    // A PNG header claiming 10000×10000 pixels: refused before it is ever decoded.
    'too many pixels' => ["\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.pack('NNCCCCC', 10000, 10000, 8, 2, 0, 0, 0).pack('N', 0)],
])->throws(RuntimeException::class);

test('the clean-up command removes metadata from photos already stored', function () {
    Storage::disk('public')->put('avatars/old.jpg', jpegWithLocation());
    Storage::disk('local')->put('group-files/notes.pdf', '%PDF-1.4');

    $this->artisan('media:strip-metadata', ['--dry-run' => true])->expectsOutputToContain('Images to clean: 1')->assertSuccessful();
    expect(Storage::disk('public')->get('avatars/old.jpg'))->toContain('SECRET-LOCATION');

    $this->artisan('media:strip-metadata')->expectsOutputToContain('Images cleaned: 1')->assertSuccessful();
    expectNoMetadata(Storage::disk('public')->get('avatars/old.jpg'));
    expect(Storage::disk('local')->get('group-files/notes.pdf'))->toBe('%PDF-1.4');
});
