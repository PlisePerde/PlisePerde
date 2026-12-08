<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Services\Operations\MemoryLimit;
use InvalidArgumentException;

/**
 * Decodes and re-encodes an image with GD: drops EXIF/GPS, embedded code and polyglot payloads (GVN-11, SEC-51).
 */
final class ImageReencoder
{
    private const int BYTES_PER_PIXEL = 4;

    /** The decoded picture, its upright or scaled copy and the encoder's working buffer. */
    private const int COPIES = 3;

    private const int OVERHEAD_BYTES = 16 * 1024 * 1024;

    private const array ENCODERS = [
        'image/jpeg' => 'imagejpeg',
        'image/png' => 'imagepng',
        'image/webp' => 'imagewebp',
    ];

    /**
     * The re-encoded picture as WebP, the format of every uploaded photo (SEC-51).
     */
    public function toWebp(string $contents, ?int $maxEdge = null): string
    {
        return $this->reencode($contents, true, $maxEdge)['contents'];
    }

    /**
     * @param  bool  $asWebp  write the result as WebP whatever the input type was (content-media.md, YRM-10); transparency is kept
     * @param  int|null  $maxEdge  longest side in pixels; none keeps the global `uploads.image_max_edge`
     * @return array{contents: string, mime: string}
     */
    public function reencode(string $contents, bool $asWebp = false, ?int $maxEdge = null): array
    {
        $mime = (string) new \finfo(FILEINFO_MIME_TYPE)->buffer($contents);

        if (! isset(self::ENCODERS[$mime])) {
            throw new InvalidArgumentException('Unsupported image type.');
        }

        $this->assertDecodable($contents);
        $this->reserveMemory($contents);

        $image = @imagecreatefromstring($contents);

        if ($image === false) {
            throw new InvalidArgumentException('The image cannot be decoded.');
        }

        if ($mime === 'image/jpeg') {
            $image = $this->uprighted($image, $contents);
        }

        $image = $this->limitSize($image, $maxEdge);

        if ($asWebp) {
            $mime = 'image/webp';
            // WebP cannot be written from a palette image; PNG and GIF sources may decode to one.
            imagepalettetotruecolor($image);
        }

        if ($mime !== 'image/jpeg') {
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }

        ob_start();

        match ($mime) {
            'image/jpeg' => imagejpeg($image, null, config()->integer('uploads.image_quality')),
            'image/png' => imagepng($image),
            default => imagewebp($image, null, config()->integer('uploads.image_quality')),
        };

        return ['contents' => (string) ob_get_clean(), 'mime' => $mime];
    }

    /**
     * A small file can hold a picture of billions of pixels (a "decompression bomb"): the size is read from the header and checked
     * before GD allocates anything for it.
     */
    private function assertDecodable(string $contents): void
    {
        $size = @getimagesizefromstring($contents);

        if ($size === false || config()->integer('uploads.image_max_pixels') < $size[0] * $size[1]) {
            throw new InvalidArgumentException('The image is too large to process.');
        }
    }

    /**
     * GD holds a decoded picture at about 4 bytes a pixel, and a re-encode needs the original plus a scaled or rotated copy: a
     * command line or an unconfigured pool left at 128M ran out on an ordinary 1200x630 cover. The limit is raised to what this
     * picture needs (never lowered), so the bound is the pixel limit, not the host's default.
     */
    private function reserveMemory(string $contents): void
    {
        $size = @getimagesizefromstring($contents);
        $pixels = $size === false ? 0 : $size[0] * $size[1];
        $needed = $pixels * self::BYTES_PER_PIXEL * self::COPIES + strlen($contents) * 2 + self::OVERHEAD_BYTES;

        app(MemoryLimit::class)->atLeast((string) (memory_get_usage(true) + $needed));
    }

    /**
     * Phone photos carry their rotation in EXIF, which the re-encoding drops; the pixels are turned so the picture stays the right way up.
     */
    private function uprighted(\GdImage $image, string $contents): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($contents));
        $angle = match (is_array($exif) ? ($exif['Orientation'] ?? 1) : 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        return $rotated === false ? $image : $rotated;
    }

    private function limitSize(\GdImage $image, ?int $limit = null): \GdImage
    {
        $maxEdge = $limit ?? config()->integer('uploads.image_max_edge');
        $width = imagesx($image);
        $height = imagesy($image);

        if (max($width, $height) <= $maxEdge) {
            return $image;
        }

        $scaled = imagescale($image, $width >= $height ? $maxEdge : (int) round($width * $maxEdge / $height));

        return $scaled === false ? $image : $scaled;
    }
}
