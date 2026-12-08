<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Services\Inventory\MaterialQuantity;
use Illuminate\Support\Facades\DB;

/**
 * What a hand-typed purchase order breaks of the supplier's own terms (the least it sells, the pack it sells in). The
 * suggestion screen already follows them; a typed order is not refused for it, but the buyer is told before the supplier is.
 */
final class SupplierOrderAdvice
{
    /**
     * @param  array<int, int>  $quantities  material id => ordered quantity in base units
     * @return list<string> one sentence per material that is below the minimum or not a whole number of packs
     */
    public function for(int $supplierId, array $quantities): array
    {
        $terms = DB::table('supplier_materials as sm')->join('materials as m', 'm.id', '=', 'sm.material_id')
            ->where('sm.supplier_id', $supplierId)->whereIn('sm.material_id', array_keys($quantities))
            ->get(['sm.material_id', 'sm.min_order_qty', 'sm.pack_qty', 'm.code_key', 'm.unit']);
        $notes = [];

        foreach ($terms as $term) {
            $quantity = $quantities[(int) $term->material_id];
            $material = (string) $term->code_key;
            $show = static fn (int $amount): string => MaterialQuantity::format($amount, (string) $term->unit);

            if ($term->min_order_qty !== null && $quantity < (int) $term->min_order_qty) {
                $notes[] = (string) __('admin_operations.purchase.min_order_warning', ['material' => $material, 'min' => $show((int) $term->min_order_qty), 'quantity' => $show($quantity)]);
            }

            if ($term->pack_qty !== null && (int) $term->pack_qty > 0 && $quantity % (int) $term->pack_qty !== 0) {
                $notes[] = (string) __('admin_operations.purchase.pack_warning', ['material' => $material, 'pack' => $show((int) $term->pack_qty), 'quantity' => $show($quantity)]);
            }
        }

        return $notes;
    }
}
