<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Enums\MaterialUnit;
use App\ValueObjects\Dimensions;
use Illuminate\Support\Number;

/**
 * The one display form of a stock quantity (STK-04): millimetres read as metres, square millimetres as square metres,
 * pieces as a count. Storage stays in integer base units; nothing is computed from the text.
 */
final class MaterialQuantity
{
    public static function format(int $quantity, MaterialUnit|string $unit): string
    {
        $unit = $unit instanceof MaterialUnit ? $unit : MaterialUnit::from($unit);

        return match ($unit) {
            MaterialUnit::Millimetre => self::decimal($quantity, Dimensions::MM_PER_M).' m',
            MaterialUnit::SquareMillimetre => self::decimal($quantity, Dimensions::MM2_PER_M2).' m²',
            MaterialUnit::Piece => self::grouped($quantity).' '.__('admin_operations.units.piece'),
        };
    }

    /**
     * Two decimals, rounded half away from zero. The product is worked out on digit strings: a typed quantity can be as large as an
     * integer goes, and `quantity * 200` would leave the integer range.
     */
    private static function decimal(int $quantity, int $divisor): string
    {
        $hundredths = bcdiv(bcadd(bcmul(ltrim((string) $quantity, '-'), '200'), (string) $divisor), (string) (2 * $divisor), 0);

        return ($quantity < 0 && bccomp($hundredths, '0') > 0 ? '-' : '').self::grouped((int) bcdiv($hundredths, '100', 0)).','.str_pad(bcmod($hundredths, '100'), 2, '0', STR_PAD_LEFT);
    }

    /** A whole number with the Turkish thousands separator (12.345). */
    private static function grouped(int $number): string
    {
        return (string) Number::format($number, precision: 0, locale: 'tr');
    }
}
