<?php

declare(strict_types=1);

namespace App\Data\Pricing;

/**
 * The size a made-to-measure line is priced on: each side rounded up to the size step, and the area never below the flat-price
 * area (FYT-17). The entered size stays on the line for production; only the price uses this one.
 */
final readonly class BillableSize
{
    public function __construct(
        public int $widthMm,
        public int $heightMm,
        public int $areaMm2,
    ) {}
}
