<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Data\Pricing\GroupPrice;
use App\Models\Product;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The group price list entry of a product (B2B-06, B2B-07): a variant entry wins over a product entry, an entry outside its
 * validity window does not exist. Without an entry the product keeps the retail price.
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

        return $row->price_minor === null ? null : new GroupPrice((int) $row->price_minor);
    }
}
