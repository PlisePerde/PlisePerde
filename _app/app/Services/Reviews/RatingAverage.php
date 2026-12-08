<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use Illuminate\Support\Number;

/**
 * One rounding and one display of a star average (YRM-25): it is worked out from the integer sum and count of approved
 * reviews, kept as a dotted string for structured data, and written in the reader's number format on screen ("4,3").
 */
final class RatingAverage
{
    /**
     * @return string one decimal with a dot, rounded half up
     */
    public static function decimal(int $sum, int $count): string
    {
        return number_format($count < 1 ? 0 : intdiv($sum * 20 + $count, 2 * $count) / 10, 1, '.', '');
    }

    public static function display(string|float $average, string $locale): string
    {
        return (string) Number::format((float) $average, precision: 1, locale: $locale);
    }
}
