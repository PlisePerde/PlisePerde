<?php

declare(strict_types=1);

namespace App\Services\Documents;

use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * QR codes as inline SVG data URIs, so a PDF never loads a remote file (DOK-06). The encoded value is always an address.
 */
final readonly class Qr
{
    private const int MODULE_SCALE = 4;

    public function dataUri(string $value): string
    {
        return $this->render($value, true);
    }

    /**
     * The code as an SVG file, which prints sharp at any size (catalogues, posters).
     */
    public function svg(string $value): string
    {
        return $this->render($value, false);
    }

    private function render(string $value, bool $base64): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'outputBase64' => $base64,
            'scale' => self::MODULE_SCALE,
            'addQuietzone' => true,
        ]);

        return new QRCode($options)->render($value);
    }
}
