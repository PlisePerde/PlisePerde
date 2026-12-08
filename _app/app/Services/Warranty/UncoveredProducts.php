<?php

declare(strict_types=1);

namespace App\Services\Warranty;

use App\Enums\PublicationStatus;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Published products no active warranty term can reach: none of their own, none on an option they offer and none on a category they are in. Such a product
 * is sold with an empty warranty copy on its order lines.
 */
final class UncoveredProducts
{
    /**
     * @return Builder<Product>
     */
    public function query(): Builder
    {
        $query = Product::query()->where('status', PublicationStatus::Published->value);
        $query->getQuery()
            ->whereNotExists(static fn (QueryBuilder $own): QueryBuilder => $own->selectRaw('1')->from('warranty_policies as w')->whereColumn('w.product_id', 'products.id')->where('w.is_active', true))
            ->whereNotExists(static fn (QueryBuilder $option): QueryBuilder => $option->selectRaw('1')->from('product_options as o')->join('warranty_policies as w', 'w.option_id', '=', 'o.option_id')
                ->whereColumn('o.product_id', 'products.id')->where('o.is_active', true)->where('w.is_active', true))
            // A term of one of the product's categories covers it too (R-02).
            ->whereNotExists(static fn (QueryBuilder $category): QueryBuilder => $category->selectRaw('1')->from('category_product as c')->join('warranty_policies as w', 'w.category_id', '=', 'c.category_id')
                ->whereColumn('c.product_id', 'products.id')->where('w.is_active', true));

        return $query;
    }
}
