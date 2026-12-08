<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Models\FxRate;
use App\Models\Zone;
use App\Services\Cache\RequestMemo;
use App\Settings\RegionSettings;
use App\ValueObjects\Money;

/**
 * The currency a zone's prices are shown in and the one conversion every surface shares (BLG-12, FYT-37): the page, the card, the
 * wizard, the cart, the JSON-LD and the Merchant feed turn a base amount into the zone's currency here, with the same stored rate
 * and the same margin the order is written with, so they cannot disagree (AC-SEO-PRICE-01).
 *
 * A rate from an earlier day is renewed on the spot (BLG-14a). A rate past its maximum age still shows prices, while checkout
 * refuses the order (BLG-15). Only when no rate was ever stored for the currency are prices shown in the base currency, under
 * their true currency code, so a visitor never sees a wrong or empty amount (BLG-14b).
 */
final readonly class ZoneCurrency
{
    public function __construct(private BaseCurrency $base, private NewestFxRate $stored, private FxConverter $converter, private RegionSettings $regions, private RequestMemo $memo) {}

    /**
     * The currency the zone's prices are printed in right now.
     */
    public function code(?Zone $zone): string
    {
        return $zone instanceof Zone && $this->rateOf($zone) instanceof FxRate ? $zone->currency_code : $this->base->code();
    }

    /**
     * Whether the zone sells in another currency but no rate exists to show it with (the notice of BLG-14a).
     */
    public function isUnavailable(?Zone $zone): bool
    {
        return $zone instanceof Zone && ! $this->base->is($zone->currency_code) && ! $this->rateOf($zone) instanceof FxRate;
    }

    /**
     * One base amount in the zone's currency. Net and VAT are converted one by one and then added, the way the order stores them.
     */
    public function convert(int $baseMinor, ?Zone $zone): int
    {
        $rate = $this->rateOf($zone);

        return $rate instanceof FxRate && $zone instanceof Zone ? $this->converter->convert($baseMinor, $zone->currency_code, $rate, $this->regions->fx_margin_basis_points) : $baseMinor;
    }

    /**
     * An amount that is already in the zone's shown currency, as Money.
     */
    public function money(int $shownMinor, ?Zone $zone): Money
    {
        $code = $this->code($zone);

        return Money::ofMinor($shownMinor, $code, $this->base->exponentOf($code));
    }

    /**
     * The rate the zone's prices are shown with; null for a base currency zone and while no rate was ever stored.
     */
    public function rateOf(?Zone $zone): ?FxRate
    {
        if (! $zone instanceof Zone || $this->base->is($zone->currency_code)) {
            return null;
        }

        $currency = $zone->currency_code;

        return $this->memo->remember('fx:shown:'.$currency, function () use ($currency): ?FxRate {
            // Resolved late: the rate updater rebuilds the feeds, and the feeds show prices through this class.
            app(CurrentFxRate::class)->warm($currency);

            return $this->stored->for($currency) ?? $this->stored->newestOfAnyAge($currency);
        });
    }
}
