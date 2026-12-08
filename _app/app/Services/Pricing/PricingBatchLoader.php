<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\PriceMatrixStatus;
use App\Enums\VariantStatus;
use App\Models\Option;
use App\Models\OptionRule;
use App\Models\PriceMatrix;
use App\Models\Product;
use App\Models\ProductDimensionLimit;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\ProductVariant;
use App\Models\ProductZoneTaxOverride;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reads the price and stock rows of many products with one query per table. Tables a list has no use for (matrices, recipes) are
 * not asked at all.
 */
final class PricingBatchLoader
{
    /**
     * @param  list<int>  $productIds
     */
    public function load(array $productIds): PricingBatch
    {
        $products = Product::query()->whereKey($productIds)->get()->keyBy('id');
        $variants = ProductVariant::query()->whereIn('product_id', $productIds)->where('status', VariantStatus::Active)->orderBy('sort_order')->orderBy('id')->get();
        $values = ProductOption::query()->whereIn('product_id', $productIds)->orderBy('sort_order')->orderBy('id')->get();
        $assigned = [];

        foreach ($values as $value) {
            $assigned[(int) $value->product_id][(int) $value->option_id] = true;
        }

        $optionIds = $values->pluck('option_id')->unique()->values()->all();
        $mappings = DB::table('option_material_mappings')->whereIn('option_id', $optionIds)->get();
        [$matrices, $cells] = $this->matrices($products, $values);
        [$sheets, $lines, $conditions] = $this->recipes($products);
        $materialIds = $mappings->pluck('material_id')->concat($lines->flatten(1)->pluck('material_id'))->concat($variants->pluck('material_id'))->filter()->map(intval(...))->unique()->values();

        $rollWidths = $lines->isEmpty() || $materialIds->isEmpty() ? [] : DB::table('materials')->whereIn('id', $materialIds->all())->whereNotNull('roll_width_mm')->pluck('roll_width_mm', 'id')->map(intval(...))->all();

        return new PricingBatch(
            products: $products->toBase(),
            activeVariants: $variants->toBase()->groupBy('product_id'),
            productOptions: $values->toBase()->groupBy('product_id'),
            groupLinks: ProductOptionGroup::query()->whereIn('product_id', $productIds)->orderBy('sort_order')->get()->toBase()->groupBy('product_id'),
            optionRules: OptionRule::query()->where('is_active', true)->where(static fn ($query) => $query->whereNull('product_id')->orWhereIn('product_id', $productIds))->get(),
            options: Option::query()->whereIn('id', $optionIds)->get(),
            assignedOptionIds: $assigned,
            dimensionLimits: ProductDimensionLimit::query()->whereIn('product_id', $productIds)->get()->toBase()->groupBy('product_id'),
            taxOverrides: ProductZoneTaxOverride::query()->whereIn('product_id', $productIds)->get()->toBase()->groupBy('product_id'),
            matrices: $matrices,
            matrixCells: $cells,
            recipeSheets: $sheets,
            recipeLines: $lines,
            recipeConditions: $conditions,
            materialMappings: $mappings,
            levelMaterialIds: array_fill_keys($materialIds->all(), true),
            stockLevels: $materialIds->isEmpty() ? new Collection : DB::table('inventory_levels')->whereIn('material_id', $materialIds->all())->get(['material_id', 'on_hand_qty', 'reserved_qty'])->keyBy('material_id'),
            rollWidths: $rollWidths,
        );
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Collection<int, Product>  $products
     * @param  \Illuminate\Database\Eloquent\Collection<int, ProductOption>  $values
     * @return array{Collection<int, PriceMatrix>, Collection<int|string, Collection<int, \stdClass>>}
     */
    private function matrices($products, $values): array
    {
        $ids = $products->pluck('default_price_matrix_id')->concat($values->pluck('price_matrix_id'))->filter()->unique()->values()->all();

        if ($ids === []) {
            return [new Collection, new Collection];
        }

        return [
            PriceMatrix::query()->whereKey($ids)->where('status', PriceMatrixStatus::Active)->get()->keyBy('id')->toBase(),
            DB::table('price_matrix_cells')->whereIn('price_matrix_id', $ids)->get(['price_matrix_id', 'width_max_mm', 'height_max_mm', 'amount_minor'])->groupBy('price_matrix_id'),
        ];
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Collection<int, Product>  $products
     * @return array{Collection<int|string, \stdClass>, Collection<int|string, Collection<int, \stdClass>>, Collection<int|string, Collection<int, \stdClass>>}
     */
    private function recipes($products): array
    {
        $tracked = $products->filter(static fn (Product $product): bool => $product->has_stock_tracking)->modelKeys();

        if ($tracked === []) {
            return [new Collection, new Collection, new Collection];
        }

        $sheets = DB::table('bill_of_materials')->whereIn('product_id', $tracked)->where('status', 'active')->get()->keyBy('product_id');
        $lines = DB::table('bom_lines')->whereIn('bill_of_materials_id', $sheets->pluck('id')->all())->orderBy('line_no')->get();
        $conditions = DB::table('bom_line_conditions')->whereIn('bom_line_id', $lines->pluck('id')->all())->get()->groupBy('bom_line_id');

        return [$sheets, $lines->groupBy('bill_of_materials_id'), $conditions];
    }
}
