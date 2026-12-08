<?php

declare(strict_types=1);

namespace App\Services\Store\Fields;

use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;
use NumberFormatter;

/**
 * What the currency-input component needs to show an amount that is stored as integer minor units: the decimal places of the
 * currency, the marks of the page language and the unit symbol, all from the shop's own formatter and currency table.
 */
final readonly class CurrencyFieldFormat
{
    public function __construct(private BaseCurrency $base, private MoneyFormatter $money) {}

    /**
     * @return array{code: string, exponent: int, decimal: string, group: string, unit: string}
     */
    public function for(?string $currencyCode, string $locale): array
    {
        $code = $currencyCode ?? $this->base->code();
        $symbols = new NumberFormatter($locale, NumberFormatter::DECIMAL);

        return [
            'code' => $code,
            'exponent' => $this->base->exponentOf($code),
            'decimal' => $this->money->decimalSeparator($locale),
            'group' => $symbols->getSymbol(NumberFormatter::GROUPING_SEPARATOR_SYMBOL),
            'unit' => $this->money->unitSymbol($code, $locale),
        ];
    }

    /**
     * An amount of minor units as the bare number the field shows (no symbol), integer maths only.
     *
     * @param  array{exponent: int, decimal: string, group: string}  $format
     */
    public function plain(int $minor, array $format): string
    {
        $digits = str_pad((string) abs($minor), $format['exponent'] + 1, '0', STR_PAD_LEFT);
        $whole = $format['exponent'] === 0 ? $digits : substr($digits, 0, -$format['exponent']);
        $fraction = $format['exponent'] === 0 ? '' : $format['decimal'].substr($digits, -$format['exponent']);
        $grouped = implode($format['group'], array_reverse(array_map(strrev(...), str_split(strrev($whole), 3))));

        return ($minor < 0 ? '-' : '').$grouped.$fraction;
    }

    public function text(int $minor, string $currencyCode): string
    {
        return $this->money->formatMinor($minor, $currencyCode, app()->getLocale(), true);
    }
}
