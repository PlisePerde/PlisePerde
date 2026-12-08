<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\TurkishText;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A new draft that starts from an existing product: its texts, categories, options, rules, size limits and variants in one
 * transaction. What must be the product's own is not copied: its address, photos, price tables and barcodes.
 */
final readonly class ProductDuplicator
{
    /** Tables whose rows belong to one product and are copied as they are. */
    private const array COPIED = ['category_product', 'product_option_groups', 'product_options', 'option_rules', 'product_dimension_limits', 'product_tags', 'product_colours', 'product_zone_exclusions', 'product_zone_tax_overrides', 'product_packaging'];

    public function __construct(private AuditLogger $audit, private TurkishText $text, private CatalogOrder $order) {}

    /**
     * @param  string  $skuSuffix  added to every stock code, because a stock code names one variant only
     */
    public function duplicate(Product $source, string $skuSuffix, User $actor): Product
    {
        $copy = DB::transaction(function () use ($source, $skuSuffix): int {
            $now = now();
            $row = (array) DB::table('products')->where('id', $source->id)->lockForUpdate()->first();
            unset($row['id']);
            $id = DB::table('products')->insertGetId([...$row, 'public_id' => (string) Str::ulid(), 'status' => PublicationStatus::Draft->value, 'published_at' => null, 'archived_at' => null, 'default_price_matrix_id' => null, 'price_version' => 1, 'created_at' => $now, 'updated_at' => $now]);

            foreach (DB::table('product_translations')->where('product_id', $source->id)->get() as $translation) {
                $values = (array) $translation;
                unset($values['id']);
                // A number reads the same in every language and marks the name as the copy's.
                $name = $values['name'].' (2)';
                DB::table('product_translations')->insert([...$values, 'product_id' => $id, 'name' => $name, 'name_folded' => $this->text->fold($name, (string) $values['locale'])]);
            }

            foreach (self::COPIED as $table) {
                foreach (DB::table($table)->where('product_id', $source->id)->get() as $link) {
                    $values = (array) $link;
                    unset($values['id']);

                    if (array_key_exists('price_matrix_id', $values)) {
                        $values['price_matrix_id'] = null;
                    }

                    // The unique key of the main category names its product, so the copy gets its own.
                    if (($values['primary_key'] ?? null) !== null) {
                        $values['primary_key'] = 'primary:'.$id;
                    }

                    DB::table($table)->insert([...$values, 'product_id' => $id]);
                }
            }

            foreach (DB::table('product_variants')->where('product_id', $source->id)->orderBy('id')->get() as $variant) {
                $values = (array) $variant;
                unset($values['id']);
                DB::table('product_variants')->insert([...$values, 'product_id' => $id, 'sku_key' => $values['sku_key'].'-'.$skuSuffix, 'gtin' => null, 'mpn' => null, 'created_at' => $now, 'updated_at' => $now]);
            }

            $this->order->refresh($id);

            return $id;
        });

        $product = Product::query()->findOrFail($copy);
        $this->audit->record('catalog', 'product_duplicated', 'Product duplicated', ['source' => $source->public_id, 'copy' => $product->public_id], $product, $actor);

        return $product;
    }

    /**
     * The stock codes the copy would take that are already used.
     *
     * @return list<string>
     */
    public function takenCodes(Product $source, string $skuSuffix): array
    {
        $wanted = DB::table('product_variants')->where('product_id', $source->id)->pluck('sku_key')->map(static fn (mixed $code): string => $code.'-'.$skuSuffix)->all();

        return array_values(DB::table('product_variants')->whereIn('sku_key', $wanted)->pluck('sku_key')->map(strval(...))->all());
    }
}
