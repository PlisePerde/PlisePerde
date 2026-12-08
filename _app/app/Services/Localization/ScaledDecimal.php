<?php

declare(strict_types=1);

namespace App\Services\Localization;

/**
 * Decimal text to a scaled integer and back with bcmath only, so money, sizes, areas, quantities and rates never pass through a
 * float calculation (CODE rule, code-standards.md).
 */
final class ScaledDecimal
{
    /**
     * The plain decimal text of a value another program handed over. A native number (a spreadsheet cell, decoded JSON) is only
     * written out with six decimals; nothing is calculated with it.
     */
    public static function text(int|float|string $value): string
    {
        return is_float($value) ? self::trimZeros(sprintf('%.6F', $value)) : trim((string) $value);
    }

    /**
     * "2.5" at scale 3 is 2500; the first dropped digit rounds half up (away from zero). Null for anything but a plain number.
     */
    public static function parse(string $decimal, int $scale): ?int
    {
        if (preg_match('/^-?\d+(\.\d+)?$/', $decimal) !== 1 || ! is_numeric($decimal)) {
            return null;
        }

        return self::round(bcmul($decimal, bcpow('10', (string) $scale), 10));
    }

    /**
     * numerator / denominator at the given number of decimals, half up, as a scaled integer.
     */
    public static function ratio(int $numerator, int $denominator, int $scale): int
    {
        return self::round(bcdiv(bcmul((string) $numerator, bcpow('10', (string) $scale)), (string) $denominator, 10));
    }

    /**
     * A scaled integer as text: 1250 at scale 2 is "12.5" (trailing zeros dropped unless kept).
     */
    public static function format(int $value, int $scale, string $separator = '.', bool $keepZeros = false): string
    {
        $digits = str_pad((string) abs($value), $scale + 1, '0', STR_PAD_LEFT);
        $text = ($value < 0 ? '-' : '').substr($digits, 0, strlen($digits) - $scale).($scale > 0 ? '.'.substr($digits, -$scale) : '');

        return str_replace('.', $separator, $keepZeros || $scale === 0 ? $text : self::trimZeros($text));
    }

    /**
     * @param  numeric-string  $decimal
     */
    private static function round(string $decimal): int
    {
        return (int) bcadd($decimal, str_starts_with($decimal, '-') ? '-0.5' : '0.5', 0);
    }

    private static function trimZeros(string $decimal): string
    {
        return str_contains($decimal, '.') ? rtrim(rtrim($decimal, '0'), '.') : $decimal;
    }
}
