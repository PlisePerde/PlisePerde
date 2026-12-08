<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\ReferenceAmount;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Services\Regions\BaseCurrency;
use App\Settings\CatalogSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * The only source of a struck-through "price before" (KMP-46…KMP-50): the lowest price the product was actually offered at, campaign
 * prices included, in the catalog.price_history_days days before the running discount began, shown only when the history reaches
 * back that far and the current price is really lower. It is derived from the append-only price history; nobody types it in.
 */
final readonly class ReferencePrice
{
    public function __construct(private BaseCurrency $baseCurrency, private CatalogSettings $settings) {}

    /**
     * Lowest net unit price of the window, or null when there is not enough history.
     */
    public function lowestInWindow(Product $product, ?CarbonImmutable $at = null, ?int $runningPromotionId = null): ?int
    {
        return $this->lowest($product, $at, $runningPromotionId)?->netMinor;
    }

    /**
     * The lowest earlier price of the window that ends where the running discount began (or now, when it has no history row yet).
     */
    public function lowest(Product $product, ?CarbonImmutable $at = null, ?int $runningPromotionId = null): ?ReferenceAmount
    {
        $now = $at ?? CarbonImmutable::now();
        $startedAt = $runningPromotionId === null ? null : $this->runStart($product, $runningPromotionId, $now);
        $anchor = $startedAt ?? $now;
        $windowStart = $anchor->subDays(max(config()->integer('settings_limits.catalog.price_history_days.min'), $this->settings->price_history_days));

        $oldest = $this->rows($product)->min('effective_from');

        if ($oldest === null || CarbonImmutable::parse((string) $oldest)->greaterThan($windowStart)) {
            return null;
        }

        $row = $this->rows($product)
            ->where('effective_from', $startedAt instanceof CarbonImmutable ? '<' : '<=', $anchor)
            ->where(static function (Builder $query) use ($windowStart): void {
                $query->whereNull('effective_until')->orWhere('effective_until', '>=', $windowStart);
            })
            ->orderBy('amount_minor')->orderByDesc('effective_from')->first(['amount_minor', 'entered_amount_minor']);

        return $row instanceof PriceHistory ? new ReferenceAmount($row->amount_minor, $row->entered_amount_minor) : null;
    }

    /**
     * The net value to strike through for a discounted price, or null when no honest comparison exists.
     */
    public function strikethrough(Product $product, int $discountedUnitNetMinor, ?CarbonImmutable $at = null, ?int $runningPromotionId = null): ?int
    {
        return $this->strikethroughAmount($product, $discountedUnitNetMinor, $at, $runningPromotionId)?->netMinor;
    }

    /**
     * {@see strikethrough()} with the typed amount of that history row (spec 062).
     */
    public function strikethroughAmount(Product $product, int $discountedUnitNetMinor, ?CarbonImmutable $at = null, ?int $runningPromotionId = null): ?ReferenceAmount
    {
        $lowest = $this->lowest($product, $at, $runningPromotionId);

        return $lowest instanceof ReferenceAmount && $discountedUnitNetMinor < $lowest->netMinor ? $lowest : null;
    }

    /**
     * When the current run of a discount began: the first row of the unbroken tail of the history that carries that promotion.
     */
    private function runStart(Product $product, int $promotionId, CarbonImmutable $now): ?CarbonImmutable
    {
        $start = null;

        foreach ($this->rows($product)->where('effective_from', '<=', $now)->orderByDesc('effective_from')->orderByDesc('id')->lazy(20) as $row) {
            if ($row->promotion_id !== $promotionId) {
                break;
            }

            $start = CarbonImmutable::instance($row->effective_from);
        }

        return $start;
    }

    /**
     * @return Builder<PriceHistory>
     */
    private function rows(Product $product): Builder
    {
        return PriceHistory::query()->where('product_id', $product->id)->where('currency_code', $this->baseCurrency->code());
    }
}
