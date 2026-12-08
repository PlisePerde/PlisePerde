<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\VariantStatus;
use Illuminate\Support\Facades\DB;

/**
 * The shop lists products by stock code, read as a person reads it: FORTE-2 stands before FORTE-10 (spec 067, ADR-0746).
 * A product keeps the smallest key of its active variants in `products.catalog_sort_key`.
 */
final class CatalogOrder
{
    private const int DIGITS = 12;

    private const int LENGTH = 191;

    public function keyOf(string $sku): string
    {
        $padded = (string) preg_replace_callback('/\d+/', static fn (array $number): string => str_pad($number[0], self::DIGITS, '0', STR_PAD_LEFT), $sku);

        return substr($padded, 0, self::LENGTH);
    }

    public function refresh(int $productId): void
    {
        $keys = DB::table('product_variants')->where('product_id', $productId)->where('status', VariantStatus::Active->value)->pluck('sku_key')
            ->map(fn (mixed $sku): string => $this->keyOf((string) $sku))->all();

        DB::table('products')->where('id', $productId)->update(['catalog_sort_key' => $keys === [] ? null : min($keys)]);
    }
}
