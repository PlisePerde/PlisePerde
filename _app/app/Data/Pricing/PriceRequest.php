<?php

declare(strict_types=1);

namespace App\Data\Pricing;

/**
 * Raw, untrusted input of a price calculation: ids and sizes only, never amounts (FYT-13).
 */
final readonly class PriceRequest
{
    /**
     * @param  list<int>  $optionIds
     */
    public function __construct(
        public int $productId,
        public ?int $variantId,
        public ?int $widthMm,
        public ?int $heightMm,
        public array $optionIds,
        public int $quantity = 1,
    ) {}
}
