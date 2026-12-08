<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\PriceBreakdown;
use App\Data\Promotions\SalePrice;
use App\Enums\PriceHistorySource;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Services\Promotions\ProductSalePrice;
use App\Services\Regions\BaseCurrency;
use Illuminate\Support\Facades\DB;

/**
 * Keeps price_history in step with the price the shop actually offers: the starting price, lowered by the running unconditional
 * product discount when there is one, so a campaign price counts towards the 30-day lowest price (T-2.2.06, KMP-46…KMP-50).
 * Append only: the open row is closed and a new one opened when the price or the discount behind it moves.
 */
final readonly class PriceHistoryRecorder
{
    public function __construct(private BaseCurrency $baseCurrency, private StartingPrice $startingPrice, private ProductSalePrice $sales) {}

    public function record(Product $product, PriceHistorySource $source = PriceHistorySource::BaseChange): void
    {
        $breakdown = $this->startingPrice->for($product);

        if (! $breakdown instanceof PriceBreakdown) {
            return;
        }

        $sale = $this->sales->for($product, $breakdown->unitNetMinor, $breakdown->enteredUnitMinor);
        $amount = $sale instanceof SalePrice ? $sale->saleNetMinor : $breakdown->unitNetMinor;
        $entered = $sale instanceof SalePrice ? $sale->saleEnteredMinor : $breakdown->enteredUnitMinor;

        DB::transaction(function () use ($product, $source, $sale, $amount, $entered): void {
            // Serialised per product: two changes at once cannot both close the same open row and leave two open ones.
            DB::table('products')->where('id', $product->id)->lockForUpdate()->first();

            $open = PriceHistory::query()
                ->where('product_id', $product->id)
                ->where('currency_code', $this->baseCurrency->code())
                ->whereNull('effective_until')
                ->latest('effective_from')
                ->first();

            $promotionId = $sale?->promotionId;

            if ($open instanceof PriceHistory && $open->amount_minor === $amount && $open->entered_amount_minor === $entered && $open->promotion_id === $promotionId) {
                return;
            }

            $now = now()->startOfSecond();
            $values = [
                'amount_minor' => $amount,
                'entered_amount_minor' => $entered,
                'promotion_id' => $promotionId,
                'source' => match (true) {
                    $promotionId !== null => PriceHistorySource::PromotionStart,
                    $open?->promotion_id !== null => PriceHistorySource::PromotionEnd,
                    default => $source,
                },
            ];

            // Several base changes within one second: the earlier price was never effective, so the open row is corrected in place.
            // A discount starting or ending in the same second opens its own row, so the price before it stays on record.
            if ($open instanceof PriceHistory && $open->effective_from->greaterThanOrEqualTo($now) && $open->promotion_id === $promotionId) {
                PriceHistory::query()->whereKey($open->id)->update(['amount_minor' => $amount, 'entered_amount_minor' => $entered]);

                return;
            }

            if ($open instanceof PriceHistory) {
                $closedAt = $open->effective_from->greaterThanOrEqualTo($now) ? $open->effective_from->copy()->addSecond() : $now;
                PriceHistory::query()->whereKey($open->id)->update(['effective_until' => $closedAt]);
                $now = $closedAt;
            }

            PriceHistory::query()->create($values + [
                'product_id' => $product->id,
                'currency_code' => $this->baseCurrency->code(),
                'effective_from' => $now,
            ]);
        });
    }
}
