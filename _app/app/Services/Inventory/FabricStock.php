<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\Option;
use App\Models\Product;
use App\Services\Cache\FailSoftCache;
use App\Services\Pricing\BillableSizeResolver;
use App\Services\Production\Formula\FormulaEvaluator;
use App\Services\Production\Formula\Rational;
use App\Settings\InventorySettings;
use Illuminate\Support\Facades\DB;

/**
 * Which fabrics the entered size cannot be made from right now (SHB-10, STK-27): for every fabric, the need of the active recipe's
 * fabric lines at this size and quantity is compared with the free stock of the mapped material. Informing only; the reservation at
 * checkout decides. Nothing is out of stock while backorders are allowed (Q-60). The answer is cached like every availability answer.
 */
final readonly class FabricStock
{
    public function __construct(private FormulaEvaluator $formulas, private BillableSizeResolver $sizes, private InventorySettings $settings) {}

    /**
     * @param  list<Option>  $fabrics
     * @param  array<int, int>  $chosen  option group id => chosen option id, for recipe line conditions
     * @return list<int> option ids of the fabrics without enough stock
     */
    public function soldOut(Product $product, array $fabrics, int $widthMm, int $heightMm, int $quantity, array $chosen): array
    {
        if ($fabrics === [] || ! $product->has_stock_tracking || $this->settings->allow_backorder) {
            return [];
        }

        $ids = array_map(static fn (Option $fabric): int => $fabric->id, $fabrics);
        $key = 'fabric-stock:'.sha1(json_encode([$product->id, $ids, $widthMm, $heightMm, $quantity, $chosen], JSON_THROW_ON_ERROR));

        return app(FailSoftCache::class)->remember($key, max(0, $this->settings->availability_cache_seconds), fn (): array => $this->compute($product, $fabrics, $widthMm, $heightMm, max(1, $quantity), $chosen));
    }

    /**
     * @param  list<Option>  $fabrics
     * @param  array<int, int>  $chosen
     * @return list<int>
     */
    private function compute(Product $product, array $fabrics, int $widthMm, int $heightMm, int $quantity, array $chosen): array
    {
        $bomId = DB::table('bill_of_materials')->where('product_id', $product->id)->where('status', 'active')->value('id');

        if ($bomId === null) {
            return [];
        }

        $groupId = $fabrics[0]->option_group_id;
        $lines = DB::table('bom_lines')->where('bill_of_materials_id', $bomId)->where('kind', 'material')->where('material_source', 'selected_option')->where('option_group_id', $groupId)->get();

        if ($lines->isEmpty()) {
            return [];
        }

        $conditions = DB::table('bom_line_conditions')->whereIn('bom_line_id', $lines->pluck('id')->all())->get()->groupBy('bom_line_id');
        $mappings = DB::table('option_material_mappings')->whereIn('option_id', array_map(static fn (Option $fabric): int => $fabric->id, $fabrics))->get()
            ->mapWithKeys(static fn (\stdClass $mapping): array => [$mapping->option_id.':'.$mapping->material_role => (int) $mapping->material_id]);
        $free = DB::table('inventory_levels')->whereIn('material_id', $mappings->values()->all())->get(['material_id', 'on_hand_qty', 'reserved_qty'])
            ->mapWithKeys(static fn (\stdClass $level): array => [(int) $level->material_id => (int) $level->on_hand_qty - (int) $level->reserved_qty]);
        $variables = [
            'width_mm' => $widthMm, 'height_mm' => $heightMm, 'quantity' => 1, 'area_mm2' => $widthMm * $heightMm,
            'billable_area_mm2' => $this->sizes->resolve($product, $widthMm, $heightMm)->areaMm2,
        ];
        $rollWidths = DB::table('materials')->whereIn('id', $mappings->values()->all())->whereNotNull('roll_width_mm')->pluck('roll_width_mm', 'id');
        $soldOut = [];

        foreach ($fabrics as $fabric) {
            $selected = [$groupId => $fabric->id] + $chosen;
            $needs = [];

            foreach ($lines as $line) {
                $holds = ($conditions->get($line->id) ?? collect())->groupBy('option_group_id')
                    ->every(static fn ($rows, $group): bool => isset($selected[$group]) && $rows->contains('option_id', $selected[$group]));
                $materialId = $mappings->get($fabric->id.':'.$line->material_role);

                if ($holds && $materialId !== null) {
                    $rollWidth = $rollWidths->get($materialId);
                    $each = $this->formulas->evaluate((string) $line->quantity_formula, $rollWidth === null ? $variables : $variables + ['roll_width_mm' => (int) $rollWidth])->times(new Rational(10000 + (int) $line->waste_bp, 10000))->ceil();
                    $needs[$materialId] = ($needs[$materialId] ?? 0) + $each * $quantity;
                }
            }

            foreach ($needs as $materialId => $need) {
                if ($free->get($materialId, 0) < $need) {
                    $soldOut[] = $fabric->id;

                    break;
                }
            }
        }

        return $soldOut;
    }
}
