<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Data\Pricing\GroupPrice;
use App\Enums\PricingStrategy;
use App\Models\Product;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The group price list entry of a product (B2B-06, B2B-07): a variant entry wins over a product entry, an entry outside its
 * validity window does not exist, and an entry that does not fit the product's strategy (a matrix for a fixed-price product)
 * is ignored so the retail price applies. Without an entry the product keeps the retail price.
 */
final class GroupPriceResolver
{
    public function for(int $groupId, Product $product, int $variantId): ?GroupPrice
    {
        $now = now();
        $query = static fn (): Builder => DB::table('customer_group_prices')
            ->where('customer_group_id', $groupId)
            ->where('product_id', $product->id)
            ->where(static fn (Builder $inner) => $inner->whereNull('valid_from')->orWhere('valid_from', '<=', $now))
            ->where(static fn (Builder $inner) => $inner->whereNull('valid_until')->orWhere('valid_until', '>', $now));

        $row = $query()->where('product_variant_id', $variantId)->first() ?? $query()->whereNull('product_variant_id')->first();

        if ($row === null) {
            return null;
        }

        $matrixId = $row->price_matrix_id === null ? null : (int) $row->price_matrix_id;
        $priceMinor = $row->price_minor === null ? null : (int) $row->price_minor;

        return match ($product->pricing_strategy) {
            PricingStrategy::Matrix => $matrixId === null ? null : new GroupPrice(null, $matrixId),
            PricingStrategy::Fixed, PricingStrategy::Area => $priceMinor === null ? null : new GroupPrice($priceMinor, null),
        };
    }
}
