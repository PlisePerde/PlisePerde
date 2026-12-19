<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Models\Product;
use App\Services\Cache\CacheVersions;
use App\Services\Cache\FailSoftCache;
use App\Settings\PricingSettings;

/**
 * The price receipt of the prices page (spec 103, ADR-0840): one real window priced line by line the way the cart prices it. The
 * most affordable line of the price list, at the size of the `pricing.receipt_size` setting, with its default choices and the
 * mounting of `pricing.receipt_mounting`, is priced by WindowQuote (the same path as the price calculator), so every figure on the
 * receipt is one the shop would really ask and cannot drift from the product page.
 *
 * @phpstan-import-type WindowLine from WindowQuote
 * @phpstan-import-type EffectGroup from WindowQuote
 *
 * The receipt is a Window (WindowQuote) headed by the priced line's name and address.
 *
 * @phpstan-type Receipt array{product: string, url: string, entered: string, billed: string, area: string, rounded: bool, flat: bool, widthMm: int, heightMm: int, billedWidthMm: int, billedHeightMm: int, squareMetre: string, base: string, baseRule: string, options: list<WindowLine>, net: string, tax: string|null, gross: string, quantity: int, totalNet: string, totalGross: string, totalGrossMinor: int, totalNetMinor: int, shippingFree: bool, threshold: string|null, shippingShortfall: string|null, mounting: string|null, mountingName: string|null, effects: list<EffectGroup>}
 */
final readonly class PriceReceipt
{
    private const int CACHE_SECONDS = 86_400;

    private const int MM_PER_CM = 10;

    public function __construct(
        private PriceAtlas $atlas,
        private WindowQuote $window,
        private PricingSettings $settings,
        private CacheVersions $versions,
        private FailSoftCache $cache,
        private PriceDisplay $display,
    ) {}

    /**
     * The receipt, or null while the shop has no made-to-measure line that prices at the receipt's size.
     *
     * @return Receipt|null
     */
    public function for(string $locale): ?array
    {
        $zone = $this->display->zone();
        $key = implode(':', ['price-receipt', $this->versions->current(CacheVersions::PRICE), $zone->id ?? 0, $locale, $this->settings->receipt_size, $this->settings->receipt_mounting]);

        /** @var Receipt|null */
        return $this->cache->remember($key, self::CACHE_SECONDS, fn (): ?array => $this->build($locale));
    }

    /**
     * @return Receipt|null
     */
    private function build(string $locale): ?array
    {
        // The price list is cheapest first (PriceAtlas::table): the receipt prices the line a visitor can start from.
        $line = $this->atlas->table($locale)['rows'][0] ?? null;
        $product = $line === null ? null : Product::query()->find($line['productId']);

        if ($line === null || ! $product instanceof Product || preg_match('/^(\d+)x(\d+)$/D', $this->settings->receipt_size, $parts) !== 1) {
            return null;
        }

        $window = $this->window->price($product, (int) $parts[1] * self::MM_PER_CM, (int) $parts[2] * self::MM_PER_CM, $this->settings->receipt_mounting, 1, $locale);

        return $window === null ? null : ['product' => $line['name'], 'url' => $line['url']] + $window;
    }
}
