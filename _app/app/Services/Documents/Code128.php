<?php

declare(strict_types=1);

namespace App\Services\Documents;

use Picqer\Barcode\BarcodeGeneratorSVG;

/**
 * CODE128 barcodes as inline SVG data URIs, so a PDF never loads a remote file (DOK-06, DOK-40).
 * The value is the order's public_id or a variant sku_key, never an internal id (DOK-41).
 */
final readonly class Code128
{
    private const int HEIGHT = 50;

    private const int WIDTH_FACTOR = 2;

    public function dataUri(string $value): string
    {
        $svg = (new BarcodeGeneratorSVG)->getBarcode($value, BarcodeGeneratorSVG::TYPE_CODE_128, self::WIDTH_FACTOR, self::HEIGHT);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
