<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;
use NumberFormatter;

/**
 * What the price range control needs to draw an amount band in the shop currency: the currency unit and decimals, and the opening
 * text of both ends (the control rewrites it as the thumbs move). Amounts are minor units; nothing here divides them into decimals.
 */
final readonly class PriceRangeConfig
{
    public function __construct(private BaseCurrency $baseCurrency, private MoneyFormatter $formatter) {}

    /**
     * @return array{min: int, max: int, low: int, high: int, exponent: int, unit: string, locale: string, lowText: string, highText: string}
     */
    public function for(int $min, int $max, int $low, int $high, ?string $currency, string $locale): array
    {
        $code = $currency ?? $this->baseCurrency->code();
        $exponent = $this->baseCurrency->exponentOf($code);
        $unit = $this->formatter->unitSymbol($code, $locale);
        $numbers = new NumberFormatter($locale, NumberFormatter::DECIMAL);
        $scale = 10 ** $exponent;

        return [
            'min' => $min,
            'max' => $max,
            'low' => $low,
            'high' => $high,
            'exponent' => $exponent,
            'unit' => $unit,
            'locale' => $locale,
            'lowText' => $numbers->format(intdiv($low, $scale)).' '.$unit,
            'highText' => $numbers->format(intdiv($high, $scale)).' '.$unit,
        ];
    }
}
