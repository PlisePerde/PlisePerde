<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Enums\MaterialShortageStatus;
use App\Enums\OrderStatus;
use App\Enums\PurchaseOrderStatus;
use Illuminate\Support\Facades\DB;

/**
 * What staff need to decide on a shortage: free stock, what is on order, and which orders the free stock would serve
 * (docs/06-panels/blueprints/admin-material-shortage.md, K-04 and K-05).
 */
final class ShortageDecisionData
{
    /**
     * Stock that is on hand and not reserved for anyone, per material.
     *
     * @param  array<int, int>  $materialIds
     * @return array<int, int>
     */
    public function freeStock(array $materialIds): array
    {
        $levels = DB::table('inventory_levels')->whereIn('material_id', $materialIds)->get(['material_id', 'on_hand_qty', 'reserved_qty']);
        $free = array_fill_keys($materialIds, 0);

        foreach ($levels as $level) {
            $free[(int) $level->material_id] = max(0, (int) $level->on_hand_qty - (int) $level->reserved_qty);
        }

        return $free;
    }

    /**
     * What the sent purchase orders still bring, per material; a material with nothing on order is left out.
     *
     * @param  array<int, int>  $materialIds
     * @return array<int, int>
     */
    public function onOrder(array $materialIds): array
    {
        $rows = DB::table('purchase_orders as o')->join('purchase_order_items as i', 'i.purchase_order_id', '=', 'o.id')
            ->whereIn('o.status', [PurchaseOrderStatus::Sent->value, PurchaseOrderStatus::PartiallyReceived->value])
            ->whereIn('i.material_id', $materialIds)->get(['i.material_id', 'i.ordered_qty', 'i.received_qty', 'i.cancelled_qty']);
        $open = [];

        foreach ($rows as $row) {
            $left = max(0, (int) $row->ordered_qty - (int) $row->received_qty - (int) $row->cancelled_qty);

            if ($left > 0) {
                $open[(int) $row->material_id] = ($open[(int) $row->material_id] ?? 0) + $left;
            }
        }

        return $open;
    }

    /**
     * The orders the free stock would serve now, by the rule of the allocator: oldest first, each in full, and the first one
     * that does not fit stops the queue. Orders that are no longer alive are skipped.
     *
     * @return list<string> order numbers
     */
    public function servedNow(int $materialId): array
    {
        $free = $this->freeStock([$materialId])[$materialId];
        $served = [];
        $rows = DB::table('material_shortages as s')->join('orders as o', 'o.id', '=', 's.order_id')
            ->where('s.material_id', $materialId)->where('s.status', MaterialShortageStatus::Open->value)
            ->whereIn('o.status', OrderStatus::unpackedValues())->orderBy('s.id')->get(['s.quantity', 'o.order_number']);

        foreach ($rows as $row) {
            if ((int) $row->quantity > $free) {
                break;
            }

            $free -= (int) $row->quantity;
            $served[] = (string) $row->order_number;
        }

        return $served;
    }
}
