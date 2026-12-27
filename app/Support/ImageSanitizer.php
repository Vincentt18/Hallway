<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Re-encodes uploaded photos so that nothing but the pixels is kept. Phone photos carry
 * EXIF data such as the GPS position where they were taken, the device and the time;
 * drawing the image again from scratch drops all of it. Rotation stored in EXIF is applied
 * first, so photos still appear the right way up.
 */
class ImageSanitizer
{
    /** Longest side, in pixels, of photos shown in the app. Bigger photos are scaled down. */
    public const MAX_DIMENSION = 2560;

    /**
     * Refuse images over 25 megapixels. GD keeps about 4 bytes per pixel in memory, and turning
     * a photo the right way up briefly needs a second copy.
     */
    public const MAX_PIXELS = 25_000_000;

    /** Memory PHP may use while a photo is being processed. */
    private const MEMORY_LIMIT = '512M';

    private const JPEG_QUALITY = 85;

    private const WEBP_QUALITY = 85;

    /**
     * Clean the upload and store it on the disk, returning its path like UploadedFile::store().
     *
     * @param  string  $field  the form field, used for the validation message if the image can't be read
     * @param  int|null  $maxDimension  longest side to scale down to; null keeps the original size
     */
    public function store(
        UploadedFile $file,
        string $directory,
        string $disk,
        string $field = 'image',
        ?int $maxDimension = self::MAX_DIMENSION,
    ): string {
        try {
            [$contents, $extension] = $this->clean((string) file_get_contents($file->getRealPath()), $maxDimension);
        } catch (RuntimeException) {
            throw ValidationException::withMessages([$field => 'This image could not be processed. Please try a different JPG, PNG or WebP file.']);
        }

        $path = trim($directory, '/').'/'.pathinfo($file->hashName(), PATHINFO_FILENAME).'.'.$extension;
        Storage::disk($disk)->put($path, $contents);

        return $path;
    }

    /**
     * Re-encode raw image bytes without any metadata. Without GD, the metadata is cut out of
     * the file instead and the picture keeps its size.
     *
     * @return array{0: string, 1: string} the new bytes and their file extension
     *
     * @throws RuntimeException when the bytes are not a JPEG, PNG or WebP image GD can read
     */
    public function clean(string $bytes, ?int $maxDimension = self::MAX_DIMENSION): array
    {
        $info = @getimagesizefromstring($bytes);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new RuntimeException('Unsupported image type.');
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw new RuntimeException('Image is too large.');
        }

        if (! $this->gdAvailable()) {
            // Without GD (Vercel's PHP runtime) the picture can't be redrawn or scaled down,
            // but its metadata can still be cut out.
            $extension = match ($info[2]) {
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_PNG => 'png',
                IMAGETYPE_WEBP => 'webp',
            };

            return [(new ImageMetadataStripper)->strip($bytes, $info[2]), $extension];
        }

        $this->ensureMemory();
        $image = @imagecreatefromstring($bytes);
        if (! $image instanceof GdImage) {
            throw new RuntimeException('Image could not be decoded.');
        }

        if ($info[2] === IMAGETYPE_JPEG) {
            $image = $this->applyOrientation($image, $bytes);
        }
        if ($maxDimension) {
            $image = $this->scaleDown($image, $maxDimension);
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        $extension = match ($info[2]) {
            IMAGETYPE_JPEG => imagejpeg($image, null, self::JPEG_QUALITY) ? 'jpg' : null,
            IMAGETYPE_PNG => imagepng($image, null, 6) ? 'png' : null,
            IMAGETYPE_WEBP => imagewebp($image, null, self::WEBP_QUALITY) ? 'webp' : null,
        };
        $contents = (string) ob_get_clean();

        if (! $extension || $contents === '') {
            throw new RuntimeException('Image could not be encoded.');
        }

        return [$contents, $extension];
    }

    /** Whether PHP has the GD image library. Hosts such as Vercel's PHP runtime don't. */
    protected function gdAvailable(): bool
    {
        return function_exists('imagecreatefromstring') && function_exists('imagewebp');
    }

    private function ensureMemory(): void
    {
        $current = ini_get('memory_limit');
        if ($current !== false && $current !== '-1' && ini_parse_quantity($current) < ini_parse_quantity(self::MEMORY_LIMIT)) {
            ini_set('memory_limit', self::MEMORY_LIMIT);
        }
    }

    /** Turn the pixels the way the camera's EXIF orientation says, since that tag is dropped. */
    private function applyOrientation(GdImage $image, string $bytes): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes));
        $orientation = (int) ($exif['Orientation'] ?? 1);

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }
        $angle = match ($orientation) {
            3, 4 => 180,
            6, 7 => 270,
            5, 8 => 90,
            default => 0,
        };

        return $angle ? (imagerotate($image, $angle, 0) ?: $image) : $image;
    }

    private function scaleDown(GdImage $image, int $maxDimension): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        if (max($width, $height) <= $maxDimension) {
            return $image;
        }

        $ratio = $maxDimension / max($width, $height);
        $scaled = imagecreatetruecolor(max(1, (int) round($width * $ratio)), max(1, (int) round($height * $ratio)));
        imagealphablending($scaled, false);
        imagesavealpha($scaled, true);
        imagecopyresampled($scaled, $image, 0, 0, 0, 0, imagesx($scaled), imagesy($scaled), $width, $height);

        return $scaled;
    }
}
