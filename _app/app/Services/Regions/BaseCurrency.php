<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Models\Currency;
use App\Services\Cache\RequestMemo;
use App\Settings\RegionSettings;

/**
 * The currency every catalogue price, threshold and report is kept in (BLG-12). It is the setting `regions.base_currency`,
 * never a code typed into a class (BLG-28): the one place the rest of the code asks.
 */
final readonly class BaseCurrency
{
    public function __construct(private RegionSettings $regions, private RequestMemo $memo) {}

    public function code(): string
    {
        return $this->regions->base_currency;
    }

    public function is(string $currencyCode): bool
    {
        return $currencyCode === $this->code();
    }

    /**
     * Decimal places of a currency's minor unit, from the `currencies` table.
     */
    public function exponentOf(string $currencyCode): int
    {
        return $this->memo->remember('currency:exponent:'.$currencyCode, static fn (): int => Currency::query()->where('code', $currencyCode)->firstOrFail()->exponent);
    }

    public function exponent(): int
    {
        return $this->exponentOf($this->code());
    }
}
