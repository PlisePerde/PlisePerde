<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Services\Regions\BaseCurrency;
use App\Settings\ShippingSettings;

/**
 * Whether the shipping of a product is certainly free: its net starting price alone reaches the free shipping threshold, so the
 * cart shipping is free whatever VAT adds. Carrier rates depend on the whole cart and cannot be known per product, so every other
 * case is left to the shop's own shipping set-up. The threshold is kept in Turkish liras (Q-39), so only a lira zone qualifies.
 * The JSON-LD offer and the Merchant feed reach this rule through {@see ProductShipping}.
 */
final readonly class ProductFreeShipping
{
    public function __construct(private BaseCurrency $baseCurrency, private ShippingSettings $settings) {}

    public function applies(int $unitNetMinor, ?string $zoneCurrency): bool
    {
        $threshold = $this->thresholdFor($zoneCurrency);

        return $threshold !== null && $unitNetMinor >= $threshold;
    }

    /**
     * The order value from which shipping is free, for a zone of that currency; null when none applies.
     */
    public function thresholdFor(?string $zoneCurrency): ?int
    {
        $threshold = $this->settings->free_shipping_thresholds[$this->baseCurrency->code()] ?? null;

        return $zoneCurrency === $this->baseCurrency->code() && is_int($threshold) && $threshold > 0 ? $threshold : null;
    }
}
