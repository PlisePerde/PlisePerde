<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Enums\PurchaseOrderStatus;
use Illuminate\Support\Facades\DB;

/**
 * When a material is really on its way: the open purchase order lines that still bring it. A draft was never sent, so it
 * brings nothing.
 */
final class IncomingMaterial
{
    /**
     * The earliest open purchase line of each material that has one, read in one query; a material with nothing on order is
     * left out. A dated line comes before an undated one.
     *
     * @param  array<int, int>  $materialIds
     * @return array<int, array{date: string|null, number: string, supplier: string}>
     */
    public function earliest(array $materialIds): array
    {
        $rows = DB::table('purchase_orders as o')->join('purchase_order_items as i', 'i.purchase_order_id', '=', 'o.id')->join('suppliers as s', 's.id', '=', 'o.supplier_id')
            ->whereIn('o.status', [PurchaseOrderStatus::Sent->value, PurchaseOrderStatus::PartiallyReceived->value])
            ->whereIn('i.material_id', $materialIds)->whereRaw('i.ordered_qty > i.received_qty + i.cancelled_qty')
            ->orderBy('o.id')->get(['i.material_id', 'o.po_number', 's.name as supplier_name', DB::raw('COALESCE(i.expected_date, o.expected_date) as due')]);
        $earliest = [];

        foreach ($rows->sortBy(static fn (object $row): string => $row->due === null ? '9' : '0'.$row->due) as $row) {
            $earliest[(int) $row->material_id] ??= ['date' => $row->due === null ? null : substr((string) $row->due, 0, 10), 'number' => (string) $row->po_number, 'supplier' => (string) $row->supplier_name];
        }

        return $earliest;
    }
}
