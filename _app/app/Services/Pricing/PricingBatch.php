<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Models\Option;
use App\Models\OptionRule;
use App\Models\PriceMatrix;
use App\Models\Product;
use App\Models\ProductDimensionLimit;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\ProductVariant;
use App\Models\ProductZoneTaxOverride;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use stdClass;

/**
 * The rows of the products of one list, read together by PricingBatchLoader and served by PricingReads.
 */
final readonly class PricingBatch
{
    /**
     * @param  BaseCollection<int, Product>  $products  keyed by id
     * @param  BaseCollection<int|string, BaseCollection<int, ProductVariant>>  $activeVariants  by product id, in the shop's order
     * @param  BaseCollection<int|string, BaseCollection<int, ProductOption>>  $productOptions  by product id
     * @param  BaseCollection<int|string, BaseCollection<int, ProductOptionGroup>>  $groupLinks  by product id
     * @param  Collection<int, OptionRule>  $optionRules
     * @param  Collection<int, Option>  $options
     * @param  array<int, array<int, true>>  $assignedOptionIds  product id => option ids assigned to it
     * @param  BaseCollection<int|string, BaseCollection<int, ProductDimensionLimit>>  $dimensionLimits  by product id
     * @param  BaseCollection<int|string, BaseCollection<int, ProductZoneTaxOverride>>  $taxOverrides  by product id
     * @param  BaseCollection<int, PriceMatrix>  $matrices  active ones, keyed by id
     * @param  BaseCollection<int|string, BaseCollection<int, stdClass>>  $matrixCells  by matrix id
     * @param  BaseCollection<int|string, stdClass>  $recipeSheets  by product id
     * @param  BaseCollection<int|string, BaseCollection<int, stdClass>>  $recipeLines  by sheet id
     * @param  BaseCollection<int|string, BaseCollection<int, stdClass>>  $recipeConditions  by line id
     * @param  BaseCollection<int, stdClass>  $materialMappings
     * @param  array<int, true>  $levelMaterialIds  materials whose stock level was asked for
     * @param  BaseCollection<int|string, stdClass>  $stockLevels  by material id
     * @param  array<int, int>  $rollWidths  material id => roll width in mm, read only when a recipe is part of the list
     */
    public function __construct(
        public BaseCollection $products,
        public BaseCollection $activeVariants,
        public BaseCollection $productOptions,
        public BaseCollection $groupLinks,
        public Collection $optionRules,
        public Collection $options,
        public array $assignedOptionIds,
        public BaseCollection $dimensionLimits,
        public BaseCollection $taxOverrides,
        public BaseCollection $matrices,
        public BaseCollection $matrixCells,
        public BaseCollection $recipeSheets,
        public BaseCollection $recipeLines,
        public BaseCollection $recipeConditions,
        public BaseCollection $materialMappings,
        private array $levelMaterialIds,
        public BaseCollection $stockLevels,
        public array $rollWidths = [],
    ) {}

    public function levelsOf(int $materialId): bool
    {
        return isset($this->levelMaterialIds[$materialId]);
    }
}
