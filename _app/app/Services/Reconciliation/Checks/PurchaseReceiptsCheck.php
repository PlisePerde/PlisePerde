<?php

declare(strict_types=1);

namespace App\Services\Reconciliation\Checks;

use App\Contracts\ReconciliationCheck;
use App\Data\Reconciliation\Difference;
use Illuminate\Support\Facades\DB;

/**
 * `purchase_order_items.received_qty` equals the sum of its goods receipt lines (schema/inventory-production.md §5).
 */
final class PurchaseReceiptsCheck implements ReconciliationCheck
{
    public const string KEY = 'purchase_receipts';

    public function key(): string
    {
        return self::KEY;
    }

    public function differences(): array
    {
        $received = '(select coalesce(sum(g.quantity), 0) from goods_receipt_items g where g.purchase_order_item_id = p.id)';
        $rows = DB::table('purchase_order_items as p')->selectRaw("p.id, p.received_qty as recorded, {$received} as summed")
            ->whereRaw("p.received_qty <> {$received}")->orderBy('p.id')->get();

        return array_values($rows->map(static fn (object $row): Difference => new Difference('purchase_order_item:'.$row->id, 'received_vs_receipts', (int) $row->summed, (int) $row->recorded))->all());
    }
}
