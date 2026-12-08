<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Enums\MaterialUnit;
use App\Enums\PurchaseOrderStatus;
use App\Services\Inventory\MaterialQuantity;
use Illuminate\Support\Facades\DB;

/**
 * The purchase order lines a shortage of a material can be pegged to (K-03): sent or partly received orders whose line
 * still brings the material.
 */
final class PeggableLines
{
    /**
     * @return array<int, string> line id => label
     */
    public function for(int $materialId, MaterialUnit|string $unit): array
    {
        $rows = DB::table('purchase_orders as o')->join('purchase_order_items as i', 'i.purchase_order_id', '=', 'o.id')->join('suppliers as s', 's.id', '=', 'o.supplier_id')
            ->whereIn('o.status', [PurchaseOrderStatus::Sent->value, PurchaseOrderStatus::PartiallyReceived->value])
            ->where('i.material_id', $materialId)->whereRaw('i.ordered_qty > i.received_qty + i.cancelled_qty')
            ->orderBy('o.id')->orderBy('i.id')
            ->get(['i.id', 'o.po_number', 's.name as supplier_name', 'i.ordered_qty', 'i.received_qty', 'i.cancelled_qty', DB::raw('COALESCE(i.expected_date, o.expected_date) as due')]);
        $options = [];

        foreach ($rows as $row) {
            $options[(int) $row->id] = (string) __('order_ops.shortage.peg_line_label', [
                'number' => $row->po_number,
                'supplier' => $row->supplier_name,
                'quantity' => MaterialQuantity::format((int) $row->ordered_qty - (int) $row->received_qty - (int) $row->cancelled_qty, $unit),
                'date' => $row->due === null ? __('order_ops.shortage.peg_no_date') : date(config()->string('regional.date_format'), (int) strtotime((string) $row->due)),
            ]);
        }

        return $options;
    }
}
