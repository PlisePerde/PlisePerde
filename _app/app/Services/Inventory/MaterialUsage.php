<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Enums\PurchaseOrderStatus;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Where a material stands and who depends on it: stock, open lots, latest movements, recipes and supplier offers
 * (docs/06-panels/blueprints/admin-material.md, AQ-02 and AQ-03). Read only.
 */
final class MaterialUsage
{
    private const int LIST_ROWS = 10;

    /**
     * @return array{on_hand: int, reserved: int, on_order: int, shortage: int}
     */
    public function stock(int $materialId): array
    {
        $level = DB::table('inventory_levels')->where('material_id', $materialId)->first(['on_hand_qty', 'reserved_qty']);

        return [
            'on_hand' => (int) ($level->on_hand_qty ?? 0),
            'reserved' => (int) ($level->reserved_qty ?? 0),
            'on_order' => (int) DB::table('purchase_order_items as i')->join('purchase_orders as p', 'p.id', '=', 'i.purchase_order_id')->where('i.material_id', $materialId)
                ->whereIn('p.status', [PurchaseOrderStatus::Sent->value, PurchaseOrderStatus::PartiallyReceived->value])->sum(DB::raw('i.ordered_qty - i.received_qty - i.cancelled_qty')),
            'shortage' => (int) DB::table('material_shortages')->where('material_id', $materialId)->where('status', 'open')->sum('quantity'),
        ];
    }

    /**
     * @return list<stdClass>
     */
    public function openLots(int $materialId): array
    {
        return array_values(DB::table('material_lots')->where('material_id', $materialId)->where('is_closed', false)->where('on_hand_qty', '>', 0)
            ->orderBy('received_at')->orderBy('id')->limit(self::LIST_ROWS)->get(['lot_code', 'on_hand_qty', 'received_at'])->all());
    }

    /**
     * @return list<stdClass>
     */
    public function latestMovements(int $materialId): array
    {
        return array_values(DB::table('inventory_movements')->where('material_id', $materialId)->orderByDesc('occurred_at')->orderByDesc('id')->limit(self::LIST_ROWS)
            ->get(['occurred_at', 'reason', 'delta_on_hand', 'delta_reserved'])->all());
    }

    /**
     * Recipes in force or in draft that use the material, directly or through an option's material role.
     *
     * @return list<stdClass>
     */
    public function recipes(int $materialId): array
    {
        return array_values(DB::table('bill_of_materials as b')->whereNull('b.superseded_at')
            ->whereExists(static fn ($lines) => $lines->selectRaw('1')->from('bom_lines as l')->whereColumn('l.bill_of_materials_id', 'b.id')->where('l.material_id', $materialId))
            ->orderBy('b.product_id')->orderBy('b.version')->get(['b.public_id', 'b.version', 'b.status', 'b.product_id'])->all());
    }

    /**
     * @return list<stdClass>
     */
    public function offers(int $materialId): array
    {
        return array_values(DB::table('supplier_materials as sm')->join('suppliers as s', 's.id', '=', 'sm.supplier_id')->where('sm.material_id', $materialId)
            ->orderByDesc('sm.is_preferred')->orderBy('s.name')->get(['s.name', 'sm.unit_price_minor', 'sm.price_unit_qty', 'sm.currency_code', 'sm.is_preferred'])->all());
    }

    /**
     * Switching a material off drops it from purchase suggestions while something may still need it.
     */
    public function isInUse(int $materialId): bool
    {
        $stock = $this->stock($materialId);

        return $stock['on_hand'] > 0 || $stock['reserved'] > 0 || $stock['on_order'] > 0 || $stock['shortage'] > 0 || $this->recipes($materialId) !== [];
    }
}
