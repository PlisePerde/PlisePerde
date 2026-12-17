<?php

declare(strict_types=1);

namespace App\Services\Seo\Schema;

use App\Services\Regions\BaseCurrency;

/**
 * An amount as structured data writes it: digits and a full stop, no grouping, as many decimals as the currency has ("869.00").
 * The product offer and the prices page's offer catalogue share it, so both read the same way.
 */
final readonly class PlainAmount
{
    public function __construct(private BaseCurrency $baseCurrency) {}

    public function of(int $minor, string $currencyCode): string
    {
        // The shop's one exponent lookup, shared with the money formatting of the same page.
        $exponent = $this->baseCurrency->exponentOf($currencyCode);
        $digits = str_pad((string) abs($minor), $exponent + 1, '0', STR_PAD_LEFT);
        $plain = $exponent === 0 ? $digits : substr($digits, 0, -$exponent).'.'.substr($digits, -$exponent);

        return ($minor < 0 ? '-' : '').$plain;
    }
}
