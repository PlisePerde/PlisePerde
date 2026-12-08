<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Services\Localization\TypedDecimal;

/**
 * Converts the percentage an admin types ("20", "7,25") to the stored numerator/denominator and back, with integer maths only
 * (BLG-21, BLG-28). New rates use a denominator of 10 000; older rows with another denominator are still shown correctly.
 */
final class TaxRateForm
{
    private const int DENOMINATOR = 10_000;

    /**
     * @return array{numerator: int, denominator: int}|null null when the text is not a percentage between 0 and 100 with at most two decimals
     */
    public static function toFraction(string $percent): ?array
    {
        $text = TypedDecimal::normalise($percent);

        if ($text === null || preg_match('/^(\d{1,3})(?:\.(\d{1,2}))?$/', $text, $parts) !== 1) {
            return null;
        }

        $hundredths = (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');

        return $hundredths > 10_000 ? null : ['numerator' => $hundredths, 'denominator' => self::DENOMINATOR];
    }

    public static function toPercent(int $numerator, int $denominator): string
    {
        $hundredths = intdiv($numerator * 20_000 + $denominator, 2 * $denominator);
        $fraction = rtrim(str_pad((string) ($hundredths % 100), 2, '0', STR_PAD_LEFT), '0');
        $whole = intdiv($hundredths, 100);

        return $fraction === '' ? (string) $whole : $whole.','.$fraction;
    }
}
