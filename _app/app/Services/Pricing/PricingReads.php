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
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The catalogue rows price and stock are worked out from. Alone, each question is its own query, as fresh as the moment it is
 * asked (an order being placed relies on that). A list that prices many products wraps its work in during(): the rows of all of
 * them are then read once, whatever their number (LST-14), and forgotten again when the work ends.
 */
#[Scoped]
final class PricingReads
{
    private ?PricingBatch $batch = null;

    public function __construct(private readonly PricingBatchLoader $loader) {}

    /**
     * @template TResult
     *
     * @param  list<int>  $productIds
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function during(array $productIds, Closure $work): mixed
    {
        // A list inside a list keeps the outer batch; a product it did not load is read on its own.
        if ($this->batch instanceof PricingBatch || $productIds === []) {
            return $work();
        }

        $this->batch = $this->loader->load($productIds);

        try {
            return $work();
        } finally {
            $this->batch = null;
        }
    }

    public function product(int $productId): ?Product
    {
        return $this->batch($productId)?->products->get($productId) ?? Product::query()->whereKey($productId)->first();
    }

    /**
     * The first active variant in the shop's order.
     */
    public function defaultVariant(int $productId): ?ProductVariant
    {
        $batch = $this->batch($productId);

        if ($batch instanceof PricingBatch) {
            return $batch->activeVariants->get($productId)?->first();
        }

        return ProductVariant::query()->where('product_id', $productId)->where('status', VariantStatus::Active)->orderBy('sort_order')->orderBy('id')->first();
    }

    /**
     * The named active variant of a product, or its only one when none is named.
     */
    public function activeVariant(int $productId, ?int $variantId): ?ProductVariant
    {
        $batch = $this->batch($productId);

        if ($batch instanceof PricingBatch) {
            $variants = $batch->activeVariants->get($productId) ?? new BaseCollection;

            return $variantId === null ? ($variants->count() === 1 ? $variants->first() : null) : $variants->firstWhere('id', $variantId);
        }

        $query = ProductVariant::query()->where('product_id', $productId)->where('status', VariantStatus::Active);

        return $variantId === null ? ($query->count() === 1 ? $query->first() : null) : $query->whereKey($variantId)->first();
    }

    /**
     * The widths of the materials' rolls in millimetres, for formulas that turn a fabric area into a roll length; materials without a recorded width are absent.
     *
     * @param  list<int>  $materialIds
     * @return array<int, int> material id => roll width
     */
    public function materialRollWidthsMm(int $productId, array $materialIds): array
    {
        if ($materialIds === []) {
            return [];
        }

        $batch = $this->batch($productId);

        if ($batch instanceof PricingBatch && array_all($materialIds, static fn (int $id): bool => $batch->levelsOf($id))) {
            return $batch->rollWidths;
        }

        return DB::table('materials')->whereIn('id', array_unique($materialIds))->whereNotNull('roll_width_mm')->pluck('roll_width_mm', 'id')
            ->map(static fn (mixed $width): int => (int) $width)->all();
    }

    /**
     * The material a stocked variant is made of; read at the moment it is asked outside a list, because the link can change.
     */
    public function variantMaterialId(ProductVariant $variant): ?int
    {
        $loaded = $this->batch($variant->product_id)?->activeVariants->get($variant->product_id)?->firstWhere('id', $variant->id);
        $materialId = $loaded instanceof ProductVariant ? $loaded->getAttribute('material_id') : DB::table('product_variants')->where('id', $variant->id)->value('material_id');

        return $materialId === null ? null : (int) $materialId;
    }

    /**
     * Every value assigned to a product, active or not, in the shop's order.
     *
     * @return BaseCollection<int, ProductOption>
     */
    public function productOptions(int $productId): BaseCollection
    {
        $batch = $this->batch($productId);

        if ($batch instanceof PricingBatch) {
            return $batch->productOptions->get($productId) ?? new BaseCollection;
        }

        return ProductOption::query()->where('product_id', $productId)->orderBy('sort_order')->orderBy('id')->get()->toBase();
    }

    /**
     * @return BaseCollection<int, ProductOptionGroup>
     */
    public function groupLinks(int $productId): BaseCollection
    {
        $batch = $this->batch($productId);

        if ($batch instanceof PricingBatch) {
            return $batch->groupLinks->get($productId) ?? new BaseCollection;
        }

        return ProductOptionGroup::query()->where('product_id', $productId)->orderBy('sort_order')->get()->toBase();
    }

    /**
     * Active rules that apply to every product or to this one.
     *
     * @return Collection<int, OptionRule>
     */
    public function optionRules(int $productId): Collection
    {
        $batch = $this->batch($productId);

        if ($batch instanceof PricingBatch) {
            return $batch->optionRules->filter(static fn (OptionRule $rule): bool => $rule->product_id === null || $rule->product_id === $productId)->values();
        }

        return OptionRule::query()->where('is_active', true)->where(static fn ($query) => $query->whereNull('product_id')->orWhere('product_id', $productId))->get();
    }

    /**
     * The active ones among the named options.
     *
     * @param  array<int, int>  $optionIds
     * @return Collection<int, Option>
     */
    public function activeOptions(int $productId, array $optionIds): Collection
    {
        $batch = $this->batch($productId);

        if ($batch instanceof PricingBatch && array_all($optionIds, static fn (int $id): bool => isset($batch->assignedOptionIds[$productId][$id]))) {
            return $batch->options->filter(static fn (Option $option): bool => $option->is_active && in_array($option->id, $optionIds, true))->values();
        }

        return Option::query()->whereIn('id', array_unique($optionIds))->where('is_active', true)->get();
    }

    /**
     * @param  array<int, int>  $optionIds
     * @return BaseCollection<int, ProductDimensionLimit>
     */
    public function dimensionLimits(int $productId, array $optionIds): BaseCollection
    {
        $batch = $this->batch($productId);

        if ($batch instanceof PricingBatch) {
            return ($batch->dimensionLimits->get($productId) ?? new BaseCollection)->filter(static fn (ProductDimensionLimit $limit): bool => in_array($limit->option_id, $optionIds, true))->values();
        }

        return ProductDimensionLimit::query()->where('product_id', $productId)->whereIn('option_id', $optionIds)->get()->toBase();
    }

    public function taxOverride(int $productId, int $zoneId): ?ProductZoneTaxOverride
    {
        $batch = $this->batch($productId);

        if ($batch instanceof PricingBatch) {
            return $batch->taxOverrides->get($productId)?->firstWhere('zone_id', $zoneId);
        }

        return ProductZoneTaxOverride::query()->where('product_id', $productId)->where('zone_id', $zoneId)->first();
    }

    public function activeMatrix(int $productId, int $matrixId): ?PriceMatrix
    {
        $loaded = $this->batch($productId)?->matrices->get($matrixId);

        return $loaded ?? PriceMatrix::query()->whereKey($matrixId)->where('status', PriceMatrixStatus::Active)->first();
    }

    /**
     * Every cell of a matrix a running list already read; null otherwise, so one price asks only for the cell it needs.
     *
     * @return BaseCollection<int, stdClass>|null
     */
    public function loadedMatrixCells(int $matrixId): ?BaseCollection
    {
        return $this->batch?->matrices->has($matrixId) === true ? ($this->batch->matrixCells->get($matrixId) ?? new BaseCollection) : null;
    }

    public function activeRecipeSheet(int $productId): ?stdClass
    {
        $batch = $this->batch($productId);

        if ($batch instanceof PricingBatch) {
            return $batch->recipeSheets->get($productId);
        }

        return DB::table('bill_of_materials')->where('product_id', $productId)->where('status', 'active')->first();
    }

    /**
     * @return BaseCollection<int, stdClass>
     */
    public function recipeLines(int $productId, int $sheetId): BaseCollection
    {
        $batch = $this->batch($productId);

        return $batch instanceof PricingBatch ? ($batch->recipeLines->get($sheetId) ?? new BaseCollection) : DB::table('bom_lines')->where('bill_of_materials_id', $sheetId)->orderBy('line_no')->get();
    }

    /**
     * @param  array<int, int>  $lineIds
     * @return BaseCollection<int|string, BaseCollection<int, stdClass>> bom_line_id => conditions
     */
    public function recipeConditions(int $productId, array $lineIds): BaseCollection
    {
        $batch = $this->batch($productId);

        return $batch?->recipeConditions->only($lineIds) ?? DB::table('bom_line_conditions')->whereIn('bom_line_id', $lineIds)->get()->groupBy('bom_line_id');
    }

    /**
     * @param  array<int, int>  $optionIds
     * @return BaseCollection<int, stdClass>
     */
    public function materialMappings(int $productId, array $optionIds): BaseCollection
    {
        $batch = $this->batch($productId);

        if ($batch instanceof PricingBatch && array_all($optionIds, static fn (int $id): bool => isset($batch->assignedOptionIds[$productId][$id]))) {
            return $batch->materialMappings->filter(static fn (stdClass $mapping): bool => in_array((int) $mapping->option_id, $optionIds, true))->values();
        }

        return DB::table('option_material_mappings')->whereIn('option_id', $optionIds)->get();
    }

    public function stockLevel(int $materialId): ?stdClass
    {
        if ($this->batch?->levelsOf($materialId) === true) {
            return $this->batch->stockLevels->get($materialId);
        }

        return DB::table('inventory_levels')->where('material_id', $materialId)->first(['on_hand_qty', 'reserved_qty']);
    }

    private function batch(int $productId): ?PricingBatch
    {
        return $this->batch?->products->has($productId) === true ? $this->batch : null;
    }
}
