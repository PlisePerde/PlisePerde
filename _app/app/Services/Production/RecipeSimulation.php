<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Data\Pricing\PriceRequest;
use App\Data\Production\ResolvedRecipe;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Exceptions\Production\RecipeException;
use App\Models\BillOfMaterial;
use App\Models\Product;
use App\Services\Inventory\MaterialQuantity;
use App\Services\Pricing\ConfigurationValidator;
use Illuminate\Support\Facades\DB;

/**
 * One version tried with a sample size and choices, through the same rules, formulas and cut sheet as a real order
 * (docs/06-panels/blueprints/admin-recipe.md, AV-03). Nothing is stored or reserved.
 */
final readonly class RecipeSimulation
{
    public function __construct(private ConfigurationValidator $validator, private RecipeResolver $recipes, private CutSheetBuilder $sheets) {}

    /**
     * @param  list<int>  $optionIds
     * @return array{error: string|null, cuts: list<string>, materials: list<string>}
     */
    public function run(BillOfMaterial $recipe, ?int $variantId, int $widthMm, int $heightMm, array $optionIds): array
    {
        $product = Product::query()->findOrFail($recipe->product_id);

        try {
            $configuration = $this->validator->evaluate($product, new PriceRequest($product->id, $variantId, $widthMm, $heightMm, $optionIds));
            $resolved = $this->recipes->resolve($configuration, DB::table('bill_of_materials')->where('id', $recipe->id)->first());
        } catch (InvalidConfigurationException|RecipeException $exception) {
            return ['error' => $exception->userMessage(), 'cuts' => [], 'materials' => []];
        }

        if (! $resolved instanceof ResolvedRecipe) {
            return ['error' => (string) __('order_ops.recipe.not_tracked'), 'cuts' => [], 'materials' => []];
        }

        $sheet = $this->sheets->build($widthMm, $resolved->outputs, $resolved->materials);

        return [
            'error' => null,
            'cuts' => array_map(static fn (array $cut): string => ($cut['label'] ?? $cut['key']).': '.$cut['value'].($cut['tolerance_mm'] === null ? '' : ' ±'.$cut['tolerance_mm'].' mm'), $sheet['outputs']),
            'materials' => array_map(static fn (array $material): string => $material['code'].' '.$material['name'].': '.MaterialQuantity::format($material['quantity'], $material['unit']), $sheet['materials']),
        ];
    }
}
