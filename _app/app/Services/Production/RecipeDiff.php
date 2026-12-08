<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Enums\RecipeStatus;
use App\Models\BillOfMaterial;
use Illuminate\Support\Facades\DB;

/**
 * The lines a version adds and drops against the one in force (AV-03). A changed line shows once on each side.
 */
final readonly class RecipeDiff
{
    public function __construct(private RecipeEditor $recipes) {}

    /**
     * @return array{added: list<string>, removed: list<string>}|null null when no other version is in force
     */
    public function againstActive(BillOfMaterial $draft): ?array
    {
        $active = BillOfMaterial::query()->where('product_id', $draft->product_id)->where('status', RecipeStatus::Active->value)->whereKeyNot($draft->id)->first();

        if (! $active instanceof BillOfMaterial) {
            return null;
        }

        $new = $this->describe($draft);
        $old = $this->describe($active);

        return ['added' => array_values(array_diff($new, $old)), 'removed' => array_values(array_diff($old, $new))];
    }

    /**
     * @return list<string>
     */
    private function describe(BillOfMaterial $recipe): array
    {
        $lines = $this->recipes->linesOf($recipe);
        $codes = DB::table('materials')->whereIn('id', array_filter(array_column($lines, 'material_id')))->pluck('code_key', 'id');

        return array_map(static function (array $line) use ($codes): string {
            $subject = match (true) {
                $line['kind'] === 'output' => __('admin.recipes.output_key').' '.$line['output_key'],
                $line['material_id'] !== null => (string) ($codes[$line['material_id']] ?? '#'.$line['material_id']),
                default => (string) $line['material_role'],
            };
            $conditions = $line['conditions'] === [] ? '' : ' ['.implode(',', array_map(static fn (array $condition): string => (string) $condition['option_id'], $line['conditions'])).']';

            return $subject.' = '.$line['quantity_formula'].((int) $line['waste_bp'] > 0 ? ' +'.$line['waste_bp'].'bp' : '').($line['kind'] === 'output' ? ' ('.$line['round_mode'].')' : '').$conditions;
        }, $lines);
    }
}
