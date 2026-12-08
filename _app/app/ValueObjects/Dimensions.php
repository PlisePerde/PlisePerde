<?php

declare(strict_types=1);

namespace App\ValueObjects;

use InvalidArgumentException;
use OverflowException;

/**
 * Width and height in whole millimetres; owns the millimetre ratios (ADR-0010). Typed centimetre text becomes millimetres
 * only in `App\Services\Catalog\DimensionParser` (CODE-33). Decimal text uses a dot; locale formatting belongs to the display layer.
 */
final readonly class Dimensions
{
    public const int MM_PER_CM = 10;

    public const int MM_PER_M = 1_000;

    public const int MM2_PER_M2 = 1_000_000;

    private function __construct(
        public int $widthMm,
        public int $heightMm,
    ) {}

    public static function ofMillimetres(int $widthMm, int $heightMm): self
    {
        if ($widthMm < 0 || $heightMm < 0) {
            throw new InvalidArgumentException('Dimensions cannot be negative.');
        }

        return new self($widthMm, $heightMm);
    }

    public function areaMm2(): int
    {
        $area = bcmul((string) $this->widthMm, (string) $this->heightMm);

        if (bccomp($area, (string) PHP_INT_MAX) > 0) {
            throw new OverflowException('Area exceeds the signed 64 bit range.');
        }

        return (int) $area;
    }

    public function widthInCentimetres(): string
    {
        return $this->millimetresToCentimetres($this->widthMm);
    }

    public function heightInCentimetres(): string
    {
        return $this->millimetresToCentimetres($this->heightMm);
    }

    public function areaInSquareMetres(): string
    {
        return $this->trimDecimal(bcdiv((string) $this->areaMm2(), (string) self::MM2_PER_M2, 6));
    }

    private function millimetresToCentimetres(int $millimetres): string
    {
        return $this->trimDecimal(bcdiv((string) $millimetres, (string) self::MM_PER_CM, 1));
    }

    private function trimDecimal(string $value): string
    {
        return str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
    }
}
