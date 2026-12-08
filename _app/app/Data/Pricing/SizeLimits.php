<?php

declare(strict_types=1);

namespace App\Data\Pricing;

/**
 * The size window a made-to-measure configuration may use: product limits narrowed by the chosen options (KAT-27).
 * Bounds are closed intervals in millimetres; a null bound is open.
 */
final readonly class SizeLimits
{
    public function __construct(
        public ?int $minWidthMm,
        public ?int $maxWidthMm,
        public ?int $minHeightMm,
        public ?int $maxHeightMm,
        public ?int $maxAreaMm2,
    ) {}

    /**
     * An empty window (minimum above maximum) makes every size invalid, so the combination cannot be bought.
     */
    public function isEmpty(): bool
    {
        return ($this->minWidthMm !== null && $this->maxWidthMm !== null && $this->minWidthMm > $this->maxWidthMm)
            || ($this->minHeightMm !== null && $this->maxHeightMm !== null && $this->minHeightMm > $this->maxHeightMm);
    }

    public function allowsSize(int $widthMm, int $heightMm, int $hardMaxMm): bool
    {
        return $this->allowsWidth($widthMm, $hardMaxMm) && $this->allowsHeight($heightMm, $hardMaxMm);
    }

    public function allowsWidth(int $widthMm, int $hardMaxMm): bool
    {
        return $widthMm >= ($this->minWidthMm ?? 1) && $widthMm <= $this->widthCeiling($hardMaxMm);
    }

    public function allowsHeight(int $heightMm, int $hardMaxMm): bool
    {
        return $heightMm >= ($this->minHeightMm ?? 1) && $heightMm <= $this->heightCeiling($hardMaxMm);
    }

    /**
     * The largest width that can be bought: the product's own limit, never above the shop-wide hard maximum.
     */
    public function widthCeiling(int $hardMaxMm): int
    {
        return min($this->maxWidthMm ?? $hardMaxMm, $hardMaxMm);
    }

    public function heightCeiling(int $hardMaxMm): int
    {
        return min($this->maxHeightMm ?? $hardMaxMm, $hardMaxMm);
    }

    public function allowsArea(int $widthMm, int $heightMm): bool
    {
        return $this->maxAreaMm2 === null || $widthMm * $heightMm <= $this->maxAreaMm2;
    }
}
