<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\Category;
use App\Models\Product;
use App\Services\Cache\RequestMemo;
use Illuminate\Support\Facades\DB;

/**
 * Exactly one primary category per product (SCT-12); the unique primary_key column enforces it in the database.
 */
final class PrimaryCategory
{
    /**
     * The id of the product's primary category. The breadcrumb, the share picture, the description fallback, similar products and
     * the Merchant feed ask the same question, so one request asks the database once.
     */
    public function idOf(Product|int $product): ?int
    {
        $productId = $product instanceof Product ? $product->id : $product;

        return app(RequestMemo::class)->remember('primary-category:'.$productId, static function () use ($productId): ?int {
            $id = DB::table('category_product')->where('product_id', $productId)->where('is_primary', 1)->value('category_id');

            return $id === null ? null : (int) $id;
        });
    }

    public function assign(Product $product, Category $category): void
    {
        DB::transaction(function () use ($product, $category): void {
            DB::table('category_product')
                ->where('product_id', $product->id)
                ->where('is_primary', 1)
                ->update(['is_primary' => 0, 'primary_key' => null]);

            if ($product->categories()->whereKey($category->id)->exists()) {
                $product->categories()->updateExistingPivot($category->id, ['is_primary' => true, 'primary_key' => $this->key($product)]);

                return;
            }

            $product->categories()->attach($category->id, ['is_primary' => true, 'primary_key' => $this->key($product)]);
        });
    }

    private function key(Product $product): string
    {
        return 'primary:'.$product->id;
    }
}
