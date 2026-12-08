<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Models\FxRate;
use App\Services\Localization\ScaledDecimal;

/**
 * How a stored exchange rate reads on a screen: "1 EUR = 36,5 TRY", at most six decimals without trailing zeros. The rate itself stays
 * the integer fraction it is stored as; the exact decimal division happens only here, for display.
 */
final class FxRateFigure
{
    private const int DECIMALS = 6;

    public static function format(FxRate $rate): string
    {
        return ScaledDecimal::format(ScaledDecimal::ratio($rate->rate_numerator, $rate->rate_denominator, self::DECIMALS), self::DECIMALS, ',').' '.$rate->quote_currency_code;
    }
}
