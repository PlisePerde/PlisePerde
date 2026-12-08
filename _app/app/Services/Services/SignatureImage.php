<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Exceptions\Services\AppointmentException;
use GdImage;

/**
 * Checks and cleans a signature drawn on the screen (HZM-40). The browser sends a PNG as a data URL; nothing about it is trusted:
 * it must decode, be a PNG of a sane size, carry real ink (not a blank canvas), and is then drawn again onto white, so only
 * pixels we made are kept and a transparent or hostile file never reaches the disk or the PDF.
 */
final class SignatureImage
{
    public const string PREFIX = 'data:image/png;base64,';

    public const int MAX_BYTES = 300_000;

    private const int MIN_WIDTH = 100;

    private const int MAX_WIDTH = 1200;

    private const int MIN_HEIGHT = 50;

    private const int MAX_HEIGHT = 600;

    private const int MIN_INK_PIXELS = 150;

    /**
     * The longest data URL accepted: base64 grows the bytes by a third, the factor two leaves generous room.
     */
    public static function maxDataUrlLength(): int
    {
        return self::MAX_BYTES * 2;
    }

    /**
     * @return string PNG bytes on a white background
     *
     * @throws AppointmentException
     */
    public function fromDataUrl(string $dataUrl): string
    {
        if (! str_starts_with($dataUrl, self::PREFIX) || strlen($dataUrl) > self::maxDataUrlLength()) {
            throw AppointmentException::confirmationInvalid();
        }

        $bytes = base64_decode(substr($dataUrl, strlen(self::PREFIX)), true);

        if ($bytes === false || strlen($bytes) > self::MAX_BYTES || ! str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            throw AppointmentException::confirmationInvalid();
        }

        $size = @getimagesizefromstring($bytes);

        // The header is read before anything is decoded: a tiny, highly compressed file can still declare a huge canvas (memory DoS).
        if ($size === false || $size[0] < self::MIN_WIDTH || $size[0] > self::MAX_WIDTH || $size[1] < self::MIN_HEIGHT || $size[1] > self::MAX_HEIGHT) {
            throw AppointmentException::confirmationInvalid();
        }

        $source = @imagecreatefromstring($bytes);

        if (! $source instanceof GdImage) {
            throw AppointmentException::confirmationInvalid();
        }

        $width = imagesx($source);
        $height = imagesy($source);

        if ($width < self::MIN_WIDTH || $width > self::MAX_WIDTH || $height < self::MIN_HEIGHT || $height > self::MAX_HEIGHT || $this->ink($source, $width, $height) < self::MIN_INK_PIXELS) {
            throw AppointmentException::confirmationInvalid();
        }

        $clean = imagecreatetruecolor($width, $height);
        imagefill($clean, 0, 0, (int) imagecolorallocate($clean, 255, 255, 255));
        imagecopy($clean, $source, 0, 0, 0, 0, $width, $height);

        ob_start();
        imagepng($clean);

        return (string) ob_get_clean();
    }

    /**
     * Counts the pixels that are visibly drawn (not transparent and not white).
     */
    private function ink(GdImage $image, int $width, int $height): int
    {
        $count = 0;

        for ($y = 0; $y < $height; $y += 2) {
            for ($x = 0; $x < $width; $x += 2) {
                $color = imagecolorat($image, $x, $y);
                $alpha = ($color >> 24) & 0x7F;
                $red = ($color >> 16) & 0xFF;
                $green = ($color >> 8) & 0xFF;
                $blue = $color & 0xFF;

                if ($alpha < 100 && ($red < 240 || $green < 240 || $blue < 240)) {
                    $count++;
                }
            }
        }

        return $count;
    }
}
