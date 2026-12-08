<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Exceptions\Production\FormulaException;
use App\Exceptions\Production\RecipeEditorException;
use App\Models\BillOfMaterial;
use App\Models\Product;
use App\Services\Audit\AuditLogger;
use App\Services\Production\Formula\FormulaEvaluator;
use App\Services\Production\Formula\Rational;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Writes recipe drafts and moves them through draft → active → superseded (URT-01, URT-07, URT-11, SIP-11).
 * An active version is never edited; a change is a new version, and orders already placed keep their own snapshot.
 */
final readonly class RecipeEditor
{
    private const int MAX_RESULT = 1_000_000_000;

    /** A nominal roll width for the trial evaluation; the real one belongs to the material chosen at sale time. */
    private const int SAMPLE_ROLL_WIDTH_MM = 2800;

    private const array ROLES = ['fabric', 'top_profile', 'bottom_profile'];

    private const array OUTPUT_KEYS = ['fabric_cut_length', 'profile_cut_length', 'hole_count'];

    public function __construct(private FormulaEvaluator $formulas, private AuditLogger $audit) {}

    /**
     * @param  list<array<string, mixed>>  $lines
     */
    public function saveDraft(?BillOfMaterial $recipe, int $productId, ?string $notes, array $lines, int|string|null $userId): BillOfMaterial
    {
        if ($recipe instanceof BillOfMaterial && $recipe->status !== 'draft') {
            throw RecipeEditorException::notDraft();
        }

        $product = Product::query()->findOrFail($productId);

        if (! $product->type->requiresProduction() || ! $product->has_stock_tracking) {
            throw RecipeEditorException::notProducible($productId);
        }

        if ($lines === []) {
            throw RecipeEditorException::noLines();
        }

        $rows = [];

        foreach ($lines as $index => $line) {
            $rows[] = $this->normalised($product, $index + 1, $line);
        }

        return DB::transaction(function () use ($recipe, $product, $notes, $rows, $userId): BillOfMaterial {
            DB::table('products')->where('id', $product->id)->lockForUpdate()->first();

            if ($recipe instanceof BillOfMaterial) {
                // Re-read under the lock: an activation that won the race must not have its lines deleted.
                if (BillOfMaterial::query()->findOrFail($recipe->id)->status !== 'draft') {
                    throw RecipeEditorException::notDraft();
                }

                DB::table('bill_of_materials')->where('id', $recipe->id)->update(['notes' => $notes, 'updated_at' => now()]);
                DB::table('bom_lines')->where('bill_of_materials_id', $recipe->id)->delete();
            } else {
                $version = (int) DB::table('bill_of_materials')->where('product_id', $product->id)->max('version') + 1;
                $recipe = $this->createDraft($product->id, $version, $notes, $userId);
            }

            $this->writeLines($recipe->id, $rows);
            $this->audit->record('production', 'recipe_saved', 'Recipe draft saved', ['product_id' => $product->id, 'recipe_id' => $recipe->id, 'lines' => count($rows)]);

            return $recipe->refresh();
        });
    }

    public function activate(BillOfMaterial $recipe): BillOfMaterial
    {
        return DB::transaction(function () use ($recipe): BillOfMaterial {
            DB::table('products')->where('id', $recipe->product_id)->lockForUpdate()->first();
            $fresh = BillOfMaterial::query()->findOrFail($recipe->id);

            if ($fresh->status !== 'draft') {
                throw RecipeEditorException::notDraft();
            }

            if (! DB::table('bom_lines')->where('bill_of_materials_id', $fresh->id)->exists()) {
                throw RecipeEditorException::noLines();
            }

            DB::table('bill_of_materials')->where('product_id', $fresh->product_id)->where('status', 'active')
                ->update(['status' => 'superseded', 'active_key' => null, 'superseded_at' => now(), 'updated_at' => now()]);
            DB::table('bill_of_materials')->where('id', $fresh->id)
                ->update(['status' => 'active', 'active_key' => 'active:'.$fresh->product_id, 'activated_at' => now(), 'updated_at' => now()]);

            $this->audit->record('production', 'recipe_activated', 'Recipe activated', ['product_id' => $fresh->product_id, 'recipe_id' => $fresh->id, 'version' => $fresh->version]);

            return $fresh->refresh();
        });
    }

    public function newVersionFrom(BillOfMaterial $source, int|string|null $userId): BillOfMaterial
    {
        return DB::transaction(function () use ($source, $userId): BillOfMaterial {
            DB::table('products')->where('id', $source->product_id)->lockForUpdate()->first();
            $version = (int) DB::table('bill_of_materials')->where('product_id', $source->product_id)->max('version') + 1;
            $draft = $this->createDraft($source->product_id, $version, $source->notes, $userId);

            foreach (DB::table('bom_lines')->where('bill_of_materials_id', $source->id)->orderBy('line_no')->get() as $line) {
                $newId = DB::table('bom_lines')->insertGetId([
                    'bill_of_materials_id' => $draft->id, 'line_no' => $line->line_no, 'kind' => $line->kind, 'material_source' => $line->material_source,
                    'material_id' => $line->material_id, 'option_group_id' => $line->option_group_id, 'material_role' => $line->material_role,
                    'output_key' => $line->output_key, 'quantity_formula' => $line->quantity_formula, 'waste_bp' => $line->waste_bp,
                    'round_mode' => $line->round_mode, 'cut_label' => $line->cut_label,
                ]);

                foreach (DB::table('bom_line_conditions')->where('bom_line_id', $line->id)->get() as $condition) {
                    DB::table('bom_line_conditions')->insert(['bom_line_id' => $newId, 'option_group_id' => $condition->option_group_id, 'option_id' => $condition->option_id]);
                }
            }

            $this->audit->record('production', 'recipe_version_created', 'Recipe version created', ['product_id' => $source->product_id, 'from_recipe_id' => $source->id, 'recipe_id' => $draft->id]);

            return $draft->refresh();
        });
    }

    /**
     * Lines as the form edits them.
     *
     * @return list<array<string, mixed>>
     */
    public function linesOf(BillOfMaterial $recipe): array
    {
        $lines = [];

        foreach (DB::table('bom_lines')->where('bill_of_materials_id', $recipe->id)->orderBy('line_no')->get() as $line) {
            $lines[] = [
                'kind' => (string) $line->kind, 'material_source' => $line->material_source, 'material_id' => $line->material_id, 'option_group_id' => $line->option_group_id,
                'material_role' => $line->material_role, 'output_key' => $line->output_key, 'cut_label' => $line->cut_label, 'quantity_formula' => (string) $line->quantity_formula,
                'waste_bp' => $line->waste_bp, 'round_mode' => $line->round_mode,
                'conditions' => DB::table('bom_line_conditions')->where('bom_line_id', $line->id)->orderBy('id')->get(['option_group_id', 'option_id'])
                    ->map(static fn (object $condition): array => ['option_group_id' => (int) $condition->option_group_id, 'option_id' => (int) $condition->option_id])->all(),
            ];
        }

        return $lines;
    }

    /**
     * @param  array<string, mixed>  $line
     * @return array{row: array<string, mixed>, conditions: list<array{option_group_id: int, option_id: int}>}
     */
    private function normalised(Product $product, int $lineNo, array $line): array
    {
        $kind = (string) ($line['kind'] ?? '');
        $formula = trim((string) ($line['quantity_formula'] ?? ''));
        $isMaterial = $kind === 'material';

        if (! in_array($kind, ['material', 'output'], true) || $formula === '' || mb_strlen($formula) > 500) {
            throw RecipeEditorException::badLine($lineNo, 'bad_line_formula', 'kind or formula is invalid.');
        }

        $source = $isMaterial ? (is_string($line['material_source'] ?? null) ? $line['material_source'] : null) : null;
        $materialId = $source === 'fixed' ? (int) ($line['material_id'] ?? 0) : null;
        $groupId = $source === 'selected_option' ? (int) ($line['option_group_id'] ?? 0) : null;
        $role = $source === 'selected_option' && is_string($line['material_role'] ?? null) ? $line['material_role'] : null;
        $outputKey = ! $isMaterial && is_string($line['output_key'] ?? null) ? $line['output_key'] : null;
        $waste = $isMaterial ? (int) ($line['waste_bp'] ?? 0) : 0;
        $round = $isMaterial ? 'up' : (is_string($line['round_mode'] ?? null) ? $line['round_mode'] : 'nearest');

        $valid = match (true) {
            $isMaterial && $source === 'fixed' => $materialId > 0 && DB::table('materials')->where('id', $materialId)->exists(),
            $isMaterial && $source === 'selected_option' => $groupId > 0 && in_array($role, self::ROLES, true) && DB::table('option_groups')->where('id', $groupId)->exists(),
            $isMaterial => false,
            default => in_array($outputKey, self::OUTPUT_KEYS, true) && in_array($round, ['up', 'down', 'nearest'], true),
        };

        if (! $valid || $waste < 0 || $waste > 10000) {
            throw RecipeEditorException::badLine($lineNo, 'bad_line_material', 'material, output key, round mode or waste is invalid.');
        }

        $this->probe($product, $lineNo, $formula, $isMaterial, $waste, $round);

        $conditions = [];

        foreach ((array) ($line['conditions'] ?? []) as $condition) {
            $optionId = (int) ($condition['option_id'] ?? 0);
            $condGroup = (int) ($condition['option_group_id'] ?? 0);

            if (! DB::table('options')->where('id', $optionId)->where('option_group_id', $condGroup)->exists()) {
                throw RecipeEditorException::badLine($lineNo, 'bad_line_condition', 'a condition names an option outside its group.');
            }

            $conditions[$optionId] = ['option_group_id' => $condGroup, 'option_id' => $optionId];
        }

        return [
            'row' => [
                'line_no' => $lineNo, 'kind' => $kind, 'material_source' => $source, 'material_id' => $materialId, 'option_group_id' => $groupId, 'material_role' => $role,
                'output_key' => $outputKey, 'quantity_formula' => $formula, 'waste_bp' => $waste, 'round_mode' => $round,
                'cut_label' => ($line['cut_label'] ?? '') === '' ? null : mb_substr((string) $line['cut_label'], 0, 100),
            ],
            'conditions' => array_values($conditions),
        ];
    }

    /**
     * URT-11: syntax and white list, then a sample evaluation at the four limit corners and the default size.
     */
    private function probe(Product $product, int $lineNo, string $formula, bool $isMaterial, int $waste, string $round): void
    {
        try {
            $this->formulas->validate($formula);

            foreach ($this->samples($product) as [$width, $height]) {
                $area = $width * $height;
                $value = $this->formulas->evaluate($formula, [
                    'width_mm' => $width, 'height_mm' => $height, 'quantity' => 1, 'area_mm2' => $area, 'roll_width_mm' => self::SAMPLE_ROLL_WIDTH_MM, 'billable_area_mm2' => max($area, (int) $product->min_billable_area_mm2),
                ]);
                $result = $isMaterial
                    ? $value->times(new Rational(10000 + $waste, 10000))->ceil()
                    : match ($round) {
                        'down' => $value->floor(),
                        'up' => $value->ceil(),
                        default => $value->round(),
                    };

                if ($result < 1 || $result > self::MAX_RESULT) {
                    throw RecipeEditorException::badLine($lineNo, 'bad_line_result', "the result {$result} at {$width}x{$height} mm is outside 1…".self::MAX_RESULT.'.', ['result' => (string) $result, 'width' => $width, 'height' => $height, 'max' => self::MAX_RESULT]);
                }
            }
        } catch (FormulaException $exception) {
            throw RecipeEditorException::badLine($lineNo, 'bad_line_expression', $exception->getMessage());
        }
    }

    /**
     * @return list<array{int, int}>
     */
    private function samples(Product $product): array
    {
        $minW = (int) ($product->min_width_mm ?? $product->default_width_mm ?? 1000);
        $maxW = (int) ($product->max_width_mm ?? $minW);
        $minH = (int) ($product->min_height_mm ?? $product->default_height_mm ?? 1000);
        $maxH = (int) ($product->max_height_mm ?? $minH);

        return [[$minW, $minH], [$minW, $maxH], [$maxW, $minH], [$maxW, $maxH], [(int) ($product->default_width_mm ?? $minW), (int) ($product->default_height_mm ?? $minH)]];
    }

    private function createDraft(int $productId, int $version, ?string $notes, int|string|null $userId): BillOfMaterial
    {
        $id = DB::table('bill_of_materials')->insertGetId([
            'public_id' => Str::upper((string) Str::ulid()), 'product_id' => $productId, 'version' => $version, 'status' => 'draft', 'notes' => $notes,
            'created_by_user_id' => $userId === null ? null : (int) $userId, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return BillOfMaterial::query()->findOrFail($id);
    }

    /**
     * @param  list<array{row: array<string, mixed>, conditions: list<array{option_group_id: int, option_id: int}>}>  $rows
     */
    private function writeLines(int $recipeId, array $rows): void
    {
        foreach ($rows as $entry) {
            $lineId = DB::table('bom_lines')->insertGetId(['bill_of_materials_id' => $recipeId] + $entry['row']);

            foreach ($entry['conditions'] as $condition) {
                DB::table('bom_line_conditions')->insert(['bom_line_id' => $lineId] + $condition);
            }
        }
    }
}
