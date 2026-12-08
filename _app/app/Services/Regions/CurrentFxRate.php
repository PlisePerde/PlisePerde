<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Exceptions\Regions\FxRateUnavailableException;
use App\Jobs\RefreshFxRate;
use App\Models\FxRate;
use Illuminate\Support\Facades\Cache;

/**
 * The exchange rate a foreign-currency price is converted with. A visitor who starts working with such a price (opens the product,
 * types a size, adds to the cart, orders) finds a rate. When the newest one is from an earlier day it keeps serving while a queued
 * job fetches the current one (no source call inside the visitor's request, S5-031); only when no rate exists at all, the very
 * first one, is it fetched right then, under a lock and at most once in a few minutes per currency. Only when the source itself
 * cannot answer is the rate reported unavailable (BLG-14, BLG-15).
 */
final readonly class CurrentFxRate
{
    private const int LOCK_SECONDS = 20;

    public function __construct(private BaseCurrency $baseCurrency, private FxUpdater $updater, private NewestFxRate $stored) {}

    /**
     * @throws FxRateUnavailableException
     */
    public function for(string $currency): FxRate
    {
        $this->warm($currency);

        return $this->stored->for($currency) ?? throw FxRateUnavailableException::for($currency);
    }

    /**
     * Brings the rate up to date when it is missing or from an earlier day; does nothing for the base currency or a current rate.
     * An older rate is refreshed by a queued job; a missing one is fetched in the request because nothing could be shown otherwise.
     */
    public function warm(string $currency): void
    {
        if ($currency === $this->baseCurrency->code()) {
            return;
        }

        $newest = $this->stored->for($currency);

        if ($newest instanceof FxRate && $newest->rate_date->toDateString() >= now(config()->string('fx.timezone'))->toDateString()) {
            return;
        }

        // At most one attempt per currency in the retry window, however many visitors arrive; a lock keeps two from fetching at once.
        if (! Cache::add('fx:on-demand:'.$currency, true, now()->addSeconds(config()->integer('fx.on_demand_retry_seconds')))) {
            return;
        }

        if ($newest instanceof FxRate) {
            RefreshFxRate::dispatch($currency);

            return;
        }

        Cache::lock('fx:refresh:'.$currency, self::LOCK_SECONDS)->get(function () use ($currency): void {
            $this->updater->refreshOne($currency);
        });
    }
}
