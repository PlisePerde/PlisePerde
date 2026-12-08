<?php

declare(strict_types=1);

namespace App\Services\Merchant;

use App\Exceptions\Regions\FxRateUnavailableException;
use App\Models\FxRate;
use App\Services\Regions\BaseCurrency;
use App\Services\Regions\FxConverter;
use App\Services\Regions\NewestFxRate;
use App\Settings\RegionSettings;

/**
 * Turns the amounts of a feed from the base currency into the currency of the feed's zone with the newest stored rate and the
 * shop's margin, the way the cart converts (FYT-37). It never fetches a rate: the daily rate update rebuilds the feeds right after
 * it stores one (T-2.4.05.d). A feed in the base currency needs no rate.
 */
final readonly class FeedPriceConverter
{
    public function __construct(private BaseCurrency $baseCurrency, private NewestFxRate $rates, private FxConverter $converter, private RegionSettings $regions) {}

    /**
     * The newest usable rate; when only an outdated one is left it is returned too (the page keeps showing prices with it), and
     * {@see isExpired()} then marks every row as not buyable because checkout is closed (BLG-15).
     *
     * @throws FxRateUnavailableException when no rate at all is stored for the currency
     */
    public function rateFor(string $currency): ?FxRate
    {
        return $currency === $this->baseCurrency->code() ? null : ($this->rates->for($currency) ?? $this->rates->newestOfAnyAge($currency) ?? throw FxRateUnavailableException::for($currency));
    }

    /**
     * Whether checkout is closed for the currency because its rate is too old (BLG-15, merchant-center.md edge cases).
     */
    public function isExpired(string $currency): bool
    {
        return $currency !== $this->baseCurrency->code() && ! $this->rates->for($currency) instanceof FxRate;
    }

    public function convert(int $baseMinor, string $currency, ?FxRate $rate): int
    {
        return $rate instanceof FxRate ? $this->converter->convert($baseMinor, $currency, $rate, $this->regions->fx_margin_basis_points) : $baseMinor;
    }
}
