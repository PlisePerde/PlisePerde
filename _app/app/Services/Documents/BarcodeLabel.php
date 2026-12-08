<?php

declare(strict_types=1);

namespace App\Services\Documents;

/**
 * One barcode label: the variant SKU it encodes (DOK-41) and the readable product data printed under it. Never a price or a person.
 */
final readonly class BarcodeLabel
{
    public function __construct(
        public string $sku,
        public string $name,
        public ?string $size = null,
        public ?int $quantity = null,
    ) {}
}
