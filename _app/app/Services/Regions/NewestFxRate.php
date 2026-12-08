<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Models\FxRate;
use App\Settings\RegionSettings;

/**
 * The newest usable (not marked stale and not older than `regions.fx_stale_after_hours`, BLG-15) stored rate of a currency against the base currency. It only reads: nothing is fetched, so it
 * can be used by services that the rate updater itself triggers (the Merchant feeds) without a dependency loop.
 */
final readonly class NewestFxRate
{
    public function __construct(private BaseCurrency $baseCurrency, private RegionSettings $regions) {}

    public function for(string $currency): ?FxRate
    {
        return $this->newest($currency, true);
    }

    /**
     * The newest stored rate even when it is past its maximum age: prices are still shown with it while checkout stays closed (BLG-15).
     */
    public function newestOfAnyAge(string $currency): ?FxRate
    {
        return $this->newest($currency, false);
    }

    private function newest(string $currency, bool $usableOnly): ?FxRate
    {
        $query = FxRate::query()->where('base_currency_code', $currency)->where('quote_currency_code', $this->baseCurrency->code());

        if ($usableOnly) {
            // The age is checked here too, so a stopped scheduler or queue cannot keep an old rate selling.
            $query->where('is_stale', false)->where('fetched_at', '>=', now()->subHours($this->regions->fx_stale_after_hours));
        }

        return $query->orderByDesc('rate_date')->orderByDesc('fetched_at')->orderByDesc('id')->first();
    }
}
