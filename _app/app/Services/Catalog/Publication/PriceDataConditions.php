<?php

declare(strict_types=1);

namespace App\Services\Catalog\Publication;

use App\Data\Catalog\PublicationCandidate;
use App\Data\Catalog\PublicationFailure;
use App\Enums\PricingStrategy;
use App\Enums\VariantStatus;
use App\Models\ProductVariant;

/**
 * Condition 2: the price data is complete (catalog.md §2.2).
 */
final class PriceDataConditions
{
    /**
     * @return list<PublicationFailure>
     */
    public function failures(PublicationCandidate $candidate): array
    {
        $product = $candidate->product;

        if (! in_array($product->pricing_strategy, $product->type->allowedPricingStrategies($product->is_fixed_price_exception), true)) {
            return [new PublicationFailure(2, 'strategy_invalid')];
        }

        $prices = $product->exists
            ? ProductVariant::query()->where('product_id', $product->id)->where('status', VariantStatus::Active)->pluck('base_price_minor')->all()
            : [];

        if ($prices === []) {
            return [new PublicationFailure(2, 'no_active_variant')];
        }

        return match ($product->pricing_strategy) {
            PricingStrategy::Area => min($prices) > 0 ? [] : [new PublicationFailure(2, 'square_metre_price')],
            PricingStrategy::Fixed => min($prices) >= 0 ? [] : [new PublicationFailure(2, 'fixed_price')],
        };
    }
}
