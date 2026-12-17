<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Cart;
use App\Models\FxRate;
use App\Models\Zone;
use App\Services\Regions\BaseCurrency;
use App\Services\Regions\ZoneCurrency;
use App\Services\Shipping\PackageCalculator;
use App\Settings\ShippingSettings;
use LogicException;

/**
 * "Free shipping progress" for the cart (KRG-10, Q-59): the displayed (VAT included) total of products and samples after
 * campaign and coupon discounts, services excluded, against the threshold of the cart currency; without one there is no bar.
 * A cart of samples alone has no bar either: it ships in the sample envelope, whose fee no threshold waives (KRG-14, ADR-0832).
 */
final readonly class FreeShippingProgress
{
    public function __construct(private BaseCurrency $baseCurrency, private DiscountedCartTotal $total, private ShippingSettings $settings, private ZoneCurrency $currencies, private PackageCalculator $packages) {}

    /**
     * @return array{threshold_minor: int, current_minor: int, remaining_minor: int, reached: bool, percent: int}|null
     */
    public function for(Cart $cart, ?string $couponCode = null): ?array
    {
        $thresholds = $this->settings->free_shipping_thresholds;
        $threshold = $thresholds[$cart->currency_code] ?? null;

        if (! is_int($threshold) || $threshold <= 0 || $this->packages->isSampleOnly($cart)) {
            return null;
        }

        $zone = Zone::query()->findOrFail($cart->zone_id);
        // A foreign-currency cart is measured in its own currency with the same stored rate its prices are shown with.
        $rate = $this->baseCurrency->is($zone->currency_code) ? null : $this->currencies->rateOf($zone);

        if (! $rate instanceof FxRate && ! $this->baseCurrency->is($zone->currency_code)) {
            return null;
        }

        try {
            $current = $this->total->for($cart, $zone, $rate, $couponCode);
        } catch (LogicException|InvalidConfigurationException) {
            // The total is unknown (VAT of the zone not decided yet, Q-15, or a line that no longer prices): no bar rather than a broken page.
            return null;
        }

        return ['threshold_minor' => $threshold, 'current_minor' => $current, 'remaining_minor' => max(0, $threshold - $current), 'reached' => $current >= $threshold, 'percent' => min(100, intdiv($current * 100, $threshold))];
    }
}
