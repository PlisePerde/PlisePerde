<?php

declare(strict_types=1);

namespace App\Data\Shipping;

/**
 * One physical package: millimetres and grams (KRG-05).
 */
final readonly class Parcel
{
    public function __construct(
        public int $lengthMm,
        public int $widthMm,
        public int $heightMm,
        public int $weightG,
    ) {}

    public function longestSideMm(): int
    {
        return max($this->lengthMm, $this->widthMm, $this->heightMm);
    }
}
