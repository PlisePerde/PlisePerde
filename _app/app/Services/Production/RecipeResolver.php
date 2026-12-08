<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Data\Pricing\ValidConfiguration;
use App\Data\Production\ResolvedRecipe;
use App\Enums\ProductType;
use App\Exceptions\Production\RecipeException;
use App\Services\Pricing\PricingReads;
use App\Services\Pricing\PricingService;
use App\Services\Production\Formula\FormulaEvaluator;
use App\Services\Production\Formula\FormulaParser;
use App\Services\Production\Formula\Rational;
use Illuminate\Support\Collection;

/**
 * Applies the product's active recipe to a configuration (docs/03-domain/production.md URT-01…URT-13).
 * A formula describes one piece: material lines are multiplied by waste, rounded up once per line, multiplied by the
 * line quantity and summed per material (STK-16, DBA 4.1); output lines (cut sizes) use the line's own rounding.
 * A standard or fabric-sample line needs no recipe sheet: it takes one piece of its variant's material per unit (STK-02).
 * A missing mapping or an unusable result makes the line unproducible.
 */
final readonly class RecipeResolver
{
    public const int MAX_QUANTITY = 1_000_000_000;

    public function __construct(private FormulaEvaluator $formulas, private PricingService $pricing, private PricingReads $reads) {}

    /**
     * @param  \stdClass|null  $sheet  one version to try instead of the one in force (the panel's trial run)
     * @return ResolvedRecipe|null null when the product has no stock tracking and so needs no recipe
     */
    public function resolve(ValidConfiguration $configuration, ?\stdClass $sheet = null): ?ResolvedRecipe
    {
        $product = $configuration->product;

        if ($product->type === ProductType::Standard || $product->type === ProductType::FabricSample) {
            return $this->stockedItem($configuration);
        }

        if (! $product->has_stock_tracking) {
            return null;
        }

        $bom = $sheet ?? $this->reads->activeRecipeSheet($product->id);

        if (! $bom instanceof \stdClass) {
            throw RecipeException::noActiveRecipe($product->id);
        }

        $variables = [
            'width_mm' => (int) $configuration->widthMm,
            'height_mm' => (int) $configuration->heightMm,
            // Formulas describe one piece; the line quantity multiplies the rounded need afterwards (STK-16).
            'quantity' => 1,
            'area_mm2' => (int) $configuration->widthMm * (int) $configuration->heightMm,
            'billable_area_mm2' => (int) $this->pricing->billableArea($configuration),
        ];
        // A material line states the need of ONE curtain and is multiplied by the line quantity after rounding (STK-16), so its
        // `quantity` variable is 1: a formula written as "2 * quantity" can never count the line quantity twice.
        $perPiece = ['quantity' => 1] + $variables;
        $selected = $this->selection($configuration);
        $materials = [];
        $outputs = [];

        $lines = $this->reads->recipeLines($product->id, (int) $bom->id);
        // One query for every condition of the recipe instead of one per line: the cart runs this on each change.
        $conditions = $this->reads->recipeConditions($product->id, $lines->pluck('id')->map(intval(...))->all());

        // The chosen options' material mappings, loaded once for the same reason.
        $mappings = $this->reads->materialMappings($product->id, array_values($selected))
            ->mapWithKeys(static fn (\stdClass $mapping): array => [$mapping->option_id.':'.$mapping->material_role => (int) $mapping->material_id]);

        $applicable = $lines->filter(fn (\stdClass $line): bool => $this->conditionsHold($conditions->get($line->id, collect()), $selected));
        $materialIds = [];

        foreach ($applicable as $line) {
            if ($line->kind !== 'output') {
                $materialIds[$line->id] = $this->materialFor($line, $selected, $mappings);
            }
        }

        // The roll widths of all the lines' materials in one query, not one per line.
        $rollWidths = $this->reads->materialRollWidthsMm($product->id, array_values($materialIds));

        foreach ($applicable as $line) {
            if ($line->kind !== 'output') {
                $materialId = $materialIds[$line->id];
                $rollWidth = $rollWidths[$materialId] ?? null;
                $value = $this->formulas->evaluate((string) $line->quantity_formula, $rollWidth === null ? $perPiece : $perPiece + [FormulaParser::ROLL_WIDTH => $rollWidth]);
            } else {
                $value = $this->formulas->evaluate((string) $line->quantity_formula, $variables);
            }

            if ($line->kind === 'output') {
                $outputs[] = ['key' => (string) $line->output_key, 'label' => $line->cut_label, 'value' => $this->bounded($this->round($value, (string) $line->round_mode), (int) $line->line_no)];

                continue;
            }

            $withWaste = $value->times(new Rational(10000 + (int) $line->waste_bp, 10000));
            $quantity = $this->bounded($withWaste->ceil() * $configuration->quantity, (int) $line->line_no);
            $materials[$materialId] = ($materials[$materialId] ?? 0) + $quantity;
        }

        ksort($materials);

        return new ResolvedRecipe((int) $bom->id, (int) $bom->version, $materials, $outputs);
    }

    /**
     * One piece of the variant's material per unit. A tracked standard product without that link is a setup error, so it is not
     * sold; an untracked one, and a sample without a material (the link is optional for samples), reserves nothing.
     */
    private function stockedItem(ValidConfiguration $configuration): ?ResolvedRecipe
    {
        // Read at resolve time: the stock link can change after the variant was loaded.
        $materialId = $this->reads->variantMaterialId($configuration->variant);

        if ($materialId === null) {
            if ($configuration->product->type === ProductType::Standard && $configuration->product->has_stock_tracking) {
                throw RecipeException::noStockMaterial($configuration->variant->id);
            }

            return null;
        }

        return new ResolvedRecipe(null, 0, [$materialId => $this->bounded($configuration->quantity, 1)], []);
    }

    /**
     * @return array<int, int> option_group_id => chosen option id (first when a group allows several)
     */
    private function selection(ValidConfiguration $configuration): array
    {
        $selected = [];

        foreach ($configuration->options as $option) {
            $selected[$option->option_group_id] ??= $option->id;
        }

        return $selected;
    }

    /**
     * Conditions of one group are OR-ed, different groups are AND-ed; a line without conditions always applies (URT-04).
     *
     * @param  Collection<int, \stdClass>  $conditions
     * @param  array<int, int>  $selected
     */
    private function conditionsHold(Collection $conditions, array $selected): bool
    {
        $byGroup = [];

        foreach ($conditions as $condition) {
            $byGroup[(int) $condition->option_group_id][] = (int) $condition->option_id;
        }

        return array_all($byGroup, fn (array $optionIds, $groupId): bool => isset($selected[$groupId]) && in_array($selected[$groupId], $optionIds, true));
    }

    /**
     * @param  array<int, int>  $selected
     * @param  Collection<string, int>  $mappings  "option_id:material_role" => material_id
     */
    private function materialFor(\stdClass $line, array $selected, Collection $mappings): int
    {
        if ($line->material_source === 'fixed') {
            return (int) $line->material_id;
        }

        $groupId = (int) $line->option_group_id;
        $optionId = $selected[$groupId] ?? throw RecipeException::missingSelection($groupId);

        return $mappings->get($optionId.':'.$line->material_role) ?? throw RecipeException::unmappedOption($optionId, (string) $line->material_role);
    }

    private function round(Rational $value, string $mode): int
    {
        return match ($mode) {
            'down' => $value->floor(),
            'nearest' => $value->round(),
            default => $value->ceil(),
        };
    }

    private function bounded(int $quantity, int $lineNo): int
    {
        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw RecipeException::outOfRange($lineNo);
        }

        return $quantity;
    }
}
