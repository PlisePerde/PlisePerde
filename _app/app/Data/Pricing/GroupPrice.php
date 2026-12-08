<?php

declare(strict_types=1);

namespace App\Data\Pricing;

/**
 * The price list entry a group has for one product: a strategy price in kuruş or the matrix it uses (B2B-06).
 */
final readonly class GroupPrice
{
    public function __construct(public ?int $priceMinor, public ?int $matrixId) {}
}
