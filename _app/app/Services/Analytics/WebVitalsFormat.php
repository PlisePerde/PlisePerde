<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use Illuminate\Support\Number;

/**
 * How a stored Core Web Vitals number is written for the reader: CLS (kept in thousandths) as a plain number, the others in milliseconds.
 */
final class WebVitalsFormat
{
    private const string UNITLESS_METRIC = 'CLS';

    private const int UNITLESS_PRECISION = 3;

    private const int UNITLESS_FACTOR = 1000;

    public static function value(string $metric, ?int $stored): string
    {
        if ($stored === null) {
            return '—';
        }

        $locale = app()->getLocale();

        if ($metric === self::UNITLESS_METRIC) {
            return (string) Number::format($stored / self::UNITLESS_FACTOR, self::UNITLESS_PRECISION, locale: $locale);
        }

        return Number::format($stored, locale: $locale).' ms';
    }
}
