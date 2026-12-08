<?php

declare(strict_types=1);

namespace App\Services\Production;

use Illuminate\Support\Facades\DB;

/**
 * Which offered choices cannot be produced yet (URT-03): the product's active recipe takes a material from the chosen
 * value of a group (`selected_option` lines), and the value has no `option_material_mappings` row for that role. A line
 * limited to some values of the same group asks only those values for a mapping.
 */
final class OptionMaterialCoverage
{
    /**
     * @return list<int> ids of the product's active option values that lack a mapping
     */
    public function unmappedOptions(int $productId): array
    {
        $lines = DB::table('bom_lines as l')->join('bill_of_materials as b', 'b.id', '=', 'l.bill_of_materials_id')
            ->where('b.product_id', $productId)->where('b.status', 'active')->where('l.kind', 'material')->where('l.material_source', 'selected_option')
            ->get(['l.id', 'l.option_group_id', 'l.material_role']);

        if ($lines->isEmpty()) {
            return [];
        }

        $conditions = DB::table('bom_line_conditions')->whereIn('bom_line_id', $lines->pluck('id')->all())->get()->groupBy('bom_line_id');
        $options = DB::table('product_options as po')->join('options as o', 'o.id', '=', 'po.option_id')->where('po.product_id', $productId)->where('po.is_active', true)->where('o.is_active', true)
            ->get(['o.id', 'o.option_group_id'])->groupBy('option_group_id');
        $mapped = DB::table('option_material_mappings')->whereIn('option_id', $options->flatten(1)->pluck('id')->all())->get(['option_id', 'material_role'])
            ->mapWithKeys(static fn (\stdClass $row): array => [$row->option_id.':'.$row->material_role => true]);
        $unmapped = [];

        foreach ($lines as $line) {
            $limitedTo = ($conditions->get($line->id) ?? collect())->where('option_group_id', $line->option_group_id)->pluck('option_id')->all();

            foreach ($options->get($line->option_group_id) ?? [] as $option) {
                if (($limitedTo === [] || in_array($option->id, $limitedTo, true)) && ! $mapped->has($option->id.':'.$line->material_role)) {
                    $unmapped[(int) $option->id] = true;
                }
            }
        }

        return array_keys($unmapped);
    }
}
