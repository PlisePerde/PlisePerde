<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Gives the products that already exist their place in the default lists (spec 067). Only the new column is written. The key is
 * built here as `CatalogOrder` builds it today (digit runs padded to 12, 191 characters), so a later change of that class
 * cannot rewrite what this step did.
 */
return new class extends Migration
{
    public function up(): void
    {
        $keys = [];

        foreach (DB::table('product_variants')->where('status', 'active')->orderBy('id')->get(['product_id', 'sku_key']) as $variant) {
            $padded = (string) preg_replace_callback('/\d+/', static fn (array $number): string => str_pad($number[0], 12, '0', STR_PAD_LEFT), (string) $variant->sku_key);
            $keys[$variant->product_id][] = substr($padded, 0, 191);
        }

        foreach ($keys as $productId => $own) {
            DB::table('products')->where('id', $productId)->update(['catalog_sort_key' => min($own)]);
        }
    }

    public function down(): void
    {
        // The column the values stand in is dropped by the migration before this one.
    }
};
