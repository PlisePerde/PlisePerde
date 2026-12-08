<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Services\Localization\MinorUnits;
use App\Services\Localization\TypedDecimal;

/**
 * Converts what an admin types (decimal desi / kg and lira) to what is stored (thousandths and kuruş) and back.
 * Integer arithmetic only; the typed text follows TypedDecimal (comma decimal, an ambiguous "1.255" is refused).
 */
final class RateTierForm
{
    /**
     * @return int|null thousandths; null when the text is not a number with at most three decimals
     */
    public static function toMilli(string $text): ?int
    {
        return self::scaled($text, 3);
    }

    /**
     * @return int|null kuruş; null when the text is not an amount with at most two decimals
     */
    public static function toMinor(string $text): ?int
    {
        return self::scaled($text, 2);
    }

    public static function fromMilli(int $milli): string
    {
        return self::plain($milli, 3);
    }

    public static function fromMinor(int $minor): string
    {
        return str_replace('.', ',', MinorUnits::format($minor));
    }

    private static function scaled(string $text, int $decimals): ?int
    {
        $text = TypedDecimal::normalise($text);

        if ($text === null || preg_match('/^(\d+)(?:\.(\d{1,'.$decimals.'}))?$/', $text, $parts) !== 1) {
            return null;
        }

        return (int) $parts[1] * (10 ** $decimals) + (int) str_pad($parts[2] ?? '', $decimals, '0');
    }

    private static function plain(int $value, int $decimals): string
    {
        $whole = intdiv($value, 10 ** $decimals);
        $fraction = rtrim(str_pad((string) ($value % (10 ** $decimals)), $decimals, '0', STR_PAD_LEFT), '0');

        return $fraction === '' ? (string) $whole : $whole.','.$fraction;
    }
}
