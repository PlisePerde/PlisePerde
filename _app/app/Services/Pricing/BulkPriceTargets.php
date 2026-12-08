<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\PricingStrategy;
use App\Models\Option;
use App\Models\PriceMatrixCell;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

/**
 * The prices a bulk change can touch: variant base prices, matrix cells, per-product option overrides and shared option-value
 * prices. Finds them, reads their current value and writes a new one through the models (price version and history, SCT-03, KMP-47).
 */
final readonly class BulkPriceTargets
{
    /** Option kinds whose adjustment is a money amount (a percent option carries basis points and is left alone). */
    private const array MONEY_KINDS = ['fixed', 'per_area'];

    /**
     * Every price a selection touches with its current value, in a stable order (also what the spreadsheet export lists).
     *
     * @param  list<int>  $productIds
     * @param  list<int>  $optionGroupIds
     * @return list<array{type: string, id: int, product_id: int|null, old: int}>
     */
    public function targets(array $productIds, bool $includeOverrides, array $optionGroupIds): array
    {
        $targets = [];

        foreach (DB::table('products')->whereIn('id', $productIds)->orderBy('id')->get(['id', 'pricing_strategy']) as $product) {
            $productId = (int) $product->id;

            if ($product->pricing_strategy === PricingStrategy::Matrix->value) {
                foreach (DB::table('price_matrix_cells as c')->join('price_matrices as m', 'm.id', '=', 'c.price_matrix_id')->where('m.product_id', $productId)->orderBy('c.id')->get(['c.id', 'c.amount_minor']) as $cell) {
                    $targets[] = ['type' => 'matrix_cell', 'id' => (int) $cell->id, 'product_id' => $productId, 'old' => (int) $cell->amount_minor];
                }
            } else {
                foreach (DB::table('product_variants')->where('product_id', $productId)->orderBy('id')->get(['id', 'base_price_minor']) as $variant) {
                    $targets[] = ['type' => 'variant', 'id' => (int) $variant->id, 'product_id' => $productId, 'old' => (int) $variant->base_price_minor];
                }
            }

            if ($includeOverrides) {
                foreach (DB::table('product_options')->where('product_id', $productId)->whereNotNull('price_adjustment_override_minor')->orderBy('id')->get(['id', 'price_adjustment_override_minor']) as $link) {
                    $targets[] = ['type' => 'option_override', 'id' => (int) $link->id, 'product_id' => $productId, 'old' => (int) $link->price_adjustment_override_minor];
                }
            }
        }

        if ($optionGroupIds !== []) {
            foreach (DB::table('options')->whereIn('option_group_id', $optionGroupIds)->whereIn('price_adjustment_kind', self::MONEY_KINDS)->where('price_adjustment_minor', '<>', 0)->orderBy('id')->get(['id', 'price_adjustment_minor']) as $option) {
                $targets[] = ['type' => 'option_value', 'id' => (int) $option->id, 'product_id' => null, 'old' => (int) $option->price_adjustment_minor];
            }
        }

        return $targets;
    }

    /**
     * One target by its type and id with its current price, or null when it does not exist.
     *
     * @return array{type: string, id: int, product_id: int|null, old: int}|null
     */
    public function lookup(string $type, int $id): ?array
    {
        $row = match ($type) {
            'variant' => DB::table('product_variants')->where('id', $id)->first(['product_id', 'base_price_minor as price']),
            'matrix_cell' => DB::table('price_matrix_cells as c')->join('price_matrices as m', 'm.id', '=', 'c.price_matrix_id')->where('c.id', $id)->first(['m.product_id', 'c.amount_minor as price']),
            'option_override' => DB::table('product_options')->where('id', $id)->whereNotNull('price_adjustment_override_minor')->first(['product_id', 'price_adjustment_override_minor as price']),
            'option_value' => DB::table('options')->where('id', $id)->whereIn('price_adjustment_kind', self::MONEY_KINDS)->first(['price_adjustment_minor as price']),
            default => null,
        };

        if ($row === null) {
            return null;
        }

        return ['type' => $type, 'id' => $id, 'product_id' => isset($row->product_id) ? (int) $row->product_id : null, 'old' => (int) $row->price];
    }

    /**
     * A product's own price stays above zero; an option's surcharge may be free or a discount, so it may go as low as the highest unit price allows.
     */
    public function lowestAllowed(string $targetType): int
    {
        return in_array($targetType, ['option_override', 'option_value'], true) ? -config()->integer('pricing.max_unit_minor') : 1;
    }

    public function current(string $type, int $id): int
    {
        return (int) match ($type) {
            'variant' => DB::table('product_variants')->where('id', $id)->value('base_price_minor'),
            'matrix_cell' => DB::table('price_matrix_cells')->where('id', $id)->value('amount_minor'),
            'option_value' => DB::table('options')->where('id', $id)->value('price_adjustment_minor'),
            default => DB::table('product_options')->where('id', $id)->value('price_adjustment_override_minor'),
        };
    }

    public function write(string $type, int $id, int $minor): void
    {
        match ($type) {
            'variant' => ProductVariant::query()->findOrFail($id)->update(['base_price_minor' => $minor]),
            'matrix_cell' => PriceMatrixCell::query()->findOrFail($id)->update(['amount_minor' => $minor]),
            'option_value' => Option::query()->findOrFail($id)->update(['price_adjustment_minor' => $minor]),
            default => ProductOption::query()->findOrFail($id)->update(['price_adjustment_override_minor' => $minor]),
        };
    }
}
