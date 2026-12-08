<?php

declare(strict_types=1);

namespace App\Data\Shipping;

/**
 * A stored, time-limited shipping quote for one cart version (KRG-17).
 */
final readonly class ShippingOffer
{
    public function __construct(
        public string $publicId,
        public string $carrierCode,
        public string $carrierName,
        public int $amountMinor,
        public string $currencyCode,
        public int $transitMinDays,
        public int $transitMaxDays,
        public string $source,
        public bool $free,
    ) {}
}
