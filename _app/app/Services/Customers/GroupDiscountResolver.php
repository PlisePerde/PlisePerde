<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Models\Product;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The dealer discount a group gets on a product (B2B-10…12): the most specific rule wins (product, then category, then
 * everything) and rules are never added. With several matching category rules the best one for the customer applies.
 */
final class GroupDiscountResolver
{
    /**
     * @return array{bp: int, scope: string}|null
     */
    public function for(int $groupId, Product $product): ?array
    {
        $now = now();
        $valid = static fn (Builder $query): Builder => $query
            ->where('customer_group_id', $groupId)
            ->where(static fn (Builder $inner) => $inner->whereNull('valid_from')->orWhere('valid_from', '<=', $now))
            ->where(static fn (Builder $inner) => $inner->whereNull('valid_until')->orWhere('valid_until', '>', $now));

        $byProduct = $valid(DB::table('customer_group_discounts'))->where('scope', 'product')->where('product_id', $product->id)->max('discount_bp');

        if ($byProduct !== null) {
            return ['bp' => (int) $byProduct, 'scope' => 'product'];
        }

        $categoryIds = DB::table('category_product')->where('product_id', $product->id)->pluck('category_id')->all();
        $byCategory = $categoryIds === [] ? null : $valid(DB::table('customer_group_discounts'))->where('scope', 'category')->whereIn('category_id', $categoryIds)->max('discount_bp');

        if ($byCategory !== null) {
            return ['bp' => (int) $byCategory, 'scope' => 'category'];
        }

        $general = $valid(DB::table('customer_group_discounts'))->where('scope', 'all')->max('discount_bp');

        return $general === null ? null : ['bp' => (int) $general, 'scope' => 'all'];
    }
}
