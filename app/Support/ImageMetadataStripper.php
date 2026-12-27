<?php

namespace App\Support;

use RuntimeException;

/**
 * Removes metadata (GPS position, camera, times, comments) from JPEG, PNG and WebP files
 * without decoding the pixels. Used where PHP has no GD image library, such as Vercel's PHP
 * runtime; with GD, ImageSanitizer redraws the picture instead, which also scales it down.
 *
 * The picture data is copied byte for byte. A JPEG's EXIF rotation is the one tag kept, in
 * a new EXIF block holding nothing else, so photos still show the right way up.
 */
class ImageMetadataStripper
{
    /** PNG chunks needed to show the picture correctly. Everything else (text, eXIf, tIME…) goes. */
    private const PNG_CHUNKS = [
        'IHDR', 'PLTE', 'IDAT', 'IEND', 'tRNS', 'gAMA', 'cHRM', 'sRGB', 'iCCP', 'sBIT', 'bKGD', 'pHYs',
        'acTL', 'fcTL', 'fdAT',
    ];

    /** WebP chunks that hold metadata. */
    private const WEBP_METADATA = ['EXIF', 'XMP '];

    /**
     * @param  int  $type  one of IMAGETYPE_JPEG, IMAGETYPE_PNG or IMAGETYPE_WEBP
     *
     * @throws RuntimeException when the file is damaged
     */
    public function strip(string $bytes, int $type): string
    {
        return match ($type) {
            IMAGETYPE_JPEG => $this->jpeg($bytes),
            IMAGETYPE_PNG => $this->png($bytes),
            IMAGETYPE_WEBP => $this->webp($bytes),
            default => throw new RuntimeException('Unsupported image type.'),
        };
    }

    private function jpeg(string $bytes): string
    {
        if (substr($bytes, 0, 2) !== "\xFF\xD8") {
            throw new RuntimeException('Not a JPEG file.');
        }

        $orientation = $this->jpegOrientation($bytes);
        $kept = '';
        $length = strlen($bytes);
        $offset = 2;

        while ($offset < $length) {
            if ($bytes[$offset] !== "\xFF") {
                throw new RuntimeException('Damaged JPEG file.');
            }
            $marker = ord($bytes[$offset + 1] ?? "\x00");
            if ($marker === 0xFF) { // padding
                $offset++;

                continue;
            }
            if ($marker === 0xD9) { // end of image
                $kept .= "\xFF\xD9";
                break;
            }
            if ($marker === 0x01 || ($marker >= 0xD0 && $marker <= 0xD7)) { // markers without a length
                $kept .= substr($bytes, $offset, 2);
                $offset += 2;

                continue;
            }

            $size = unpack('n', substr($bytes, $offset + 2, 2))[1] ?? 0;
            if ($size < 2 || $offset + 2 + $size > $length) {
                throw new RuntimeException('Damaged JPEG file.');
            }
            $segment = substr($bytes, $offset, 2 + $size);

            if ($marker === 0xDA) {
                // Start of scan: copy the picture data up to the end-of-image marker. Inside
                // it a 0xFF byte is always followed by 0x00 or a marker, so the first FFD9 is
                // the real end; anything phones append after it (extra pictures, video) goes.
                $end = strpos($bytes, "\xFF\xD9", $offset + 2 + $size);
                $kept .= $end === false ? substr($bytes, $offset) : substr($bytes, $offset, $end + 2 - $offset);
                break;
            }
            if ($this->keepJpegSegment($marker, substr($segment, 4))) {
                $kept .= $segment;
            }
            $offset += 2 + $size;
        }

        return "\xFF\xD8".$this->orientationSegment($orientation).$kept;
    }

    /**
     * Keep what decoding needs: tables, frame headers, JFIF (APP0), colour profiles (APP2
     * ICC_PROFILE) and Adobe's colour flag (APP14). Drop EXIF and XMP (APP1), other
     * application blocks and comments.
     */
    private function keepJpegSegment(int $marker, string $data): bool
    {
        return match (true) {
            $marker === 0xE0, $marker === 0xEE => true,
            $marker === 0xE2 => str_starts_with($data, "ICC_PROFILE\x00"),
            $marker >= 0xE0 && $marker <= 0xEF, $marker === 0xFE => false,
            default => true,
        };
    }

    private function jpegOrientation(string $bytes): int
    {
        if (! function_exists('exif_read_data')) {
            return 1;
        }
        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes));
        $orientation = (int) ($exif['Orientation'] ?? 1);

        return $orientation >= 1 && $orientation <= 8 ? $orientation : 1;
    }

    /** An EXIF block holding only the rotation tag, or nothing when the photo is upright. */
    private function orientationSegment(int $orientation): string
    {
        if ($orientation === 1) {
            return '';
        }

        $data = "Exif\x00\x00"
            ."MM\x00\x2A".pack('N', 8)                       // big-endian TIFF header, first IFD at 8
            .pack('n', 1)                                    // one entry
            .pack('nnN', 0x0112, 3, 1).pack('n', $orientation)."\x00\x00" // Orientation, SHORT
            .pack('N', 0);                                   // no further IFD

        return "\xFF\xE1".pack('n', strlen($data) + 2).$data;
    }

    private function png(string $bytes): string
    {
        $signature = "\x89PNG\r\n\x1A\n";
        if (! str_starts_with($bytes, $signature)) {
            throw new RuntimeException('Not a PNG file.');
        }

        $kept = $signature;
        $length = strlen($bytes);
        $offset = 8;
        while ($offset + 12 <= $length) {
            $size = unpack('N', substr($bytes, $offset, 4))[1];
            $type = substr($bytes, $offset + 4, 4);
            if ($offset + 12 + $size > $length) {
                throw new RuntimeException('Damaged PNG file.');
            }
            if (in_array($type, self::PNG_CHUNKS, true)) {
                $kept .= substr($bytes, $offset, 12 + $size);
            }
            $offset += 12 + $size;
            if ($type === 'IEND') {
                break;
            }
        }

        return $kept;
    }

    private function webp(string $bytes): string
    {
        if (substr($bytes, 0, 4) !== 'RIFF' || substr($bytes, 8, 4) !== 'WEBP') {
            throw new RuntimeException('Not a WebP file.');
        }

        $chunks = '';
        $length = strlen($bytes);
        $offset = 12;
        while ($offset + 8 <= $length) {
            $type = substr($bytes, $offset, 4);
            $size = unpack('V', substr($bytes, $offset + 4, 4))[1];
            $padded = $size + ($size % 2);
            if ($offset + 8 + $size > $length) {
                throw new RuntimeException('Damaged WebP file.');
            }
            $chunk = substr($bytes, $offset, 8 + $padded);

            if ($type === 'VP8X') {
                // Clear the "has EXIF" (0x08) and "has XMP" (0x04) flags.
                $chunk[8] = chr(ord($chunk[8]) & ~0x0C);
            }
            if (! in_array($type, self::WEBP_METADATA, true)) {
                $chunks .= $chunk;
            }
            $offset += 8 + $padded;
        }

        return 'RIFF'.pack('V', 4 + strlen($chunks)).'WEBP'.$chunks;
    }
}
