<?php

declare(strict_types=1);

namespace App\Services\Reconciliation\Checks;

use App\Contracts\ReconciliationCheck;
use App\Data\Reconciliation\Difference;
use App\Enums\ReturnStatus;
use App\Enums\ShipmentStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * No order line ships or takes back more than was ordered; a cancelled shipment does not count (schema/cart-orders.md SCO-15).
 */
final class ShipmentQuantitiesCheck implements ReconciliationCheck
{
    public const string KEY = 'shipment_quantities';

    public function key(): string
    {
        return self::KEY;
    }

    public function differences(): array
    {
        $shipped = DB::table('shipment_items as s')->join('shipments as h', 'h.id', '=', 's.shipment_id')->where('h.status', '<>', ShipmentStatus::Cancelled->value)
            ->groupBy('s.order_item_id')->selectRaw('s.order_item_id, sum(s.quantity) as moved');
        $returned = DB::table('return_items as r')->join('returns as t', 't.id', '=', 'r.return_id')->where('t.status', '<>', ReturnStatus::Rejected->value)
            ->groupBy('r.order_item_id')->selectRaw('r.order_item_id, sum(r.quantity) as moved');

        return [...$this->over($shipped, 'shipped_over_ordered'), ...$this->over($returned, 'returned_over_ordered')];
    }

    /**
     * @return list<Difference>
     */
    private function over(Builder $movedPerLine, string $detail): array
    {
        $rows = DB::table('order_items as i')->joinSub($movedPerLine, 'm', 'm.order_item_id', '=', 'i.id')->whereColumn('m.moved', '>', 'i.quantity')
            ->orderBy('i.id')->get(['i.id', 'i.quantity as ordered', 'm.moved']);

        return array_values($rows->map(static fn (object $row): Difference => new Difference('order_item:'.$row->id, $detail, (int) $row->ordered, (int) $row->moved))->all());
    }
}
