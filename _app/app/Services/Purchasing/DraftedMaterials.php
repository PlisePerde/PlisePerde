<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Enums\PurchaseOrderStatus;
use Illuminate\Support\Facades\DB;

/**
 * Materials already waiting on a draft purchase order. A draft is not "on order", so a suggestion stays after it is made;
 * this is how staff see that someone has started the order.
 */
final class DraftedMaterials
{
    /**
     * @param  list<int>  $materialIds
     * @return array<int, list<array{number: string, public_id: string, quantity: int}>> material id => its draft orders
     */
    public function for(array $materialIds): array
    {
        $drafts = [];
        $rows = DB::table('purchase_order_items as i')->join('purchase_orders as o', 'o.id', '=', 'i.purchase_order_id')
            ->whereIn('i.material_id', $materialIds)->where('o.status', PurchaseOrderStatus::Draft->value)
            ->groupBy('i.material_id', 'o.id', 'o.po_number', 'o.public_id')->orderBy('o.id')
            ->selectRaw('i.material_id as material_id, o.po_number as number, o.public_id as public_id, sum(i.ordered_qty - i.cancelled_qty) as quantity')->get();

        foreach ($rows as $row) {
            $drafts[(int) $row->material_id][] = ['number' => (string) $row->number, 'public_id' => (string) $row->public_id, 'quantity' => (int) $row->quantity];
        }

        return $drafts;
    }
}
