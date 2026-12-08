<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use Illuminate\Support\Facades\DB;

/**
 * The orders that hold a material right now: the list shown when a count or a correction would go below the reserved
 * quantity (STK-36).
 */
final class ReservedOrders
{
    /**
     * @return list<array{order_number: string, quantity: int}> oldest order first
     */
    public function of(int $materialId): array
    {
        return array_values(DB::table('inventory_reservations as r')->join('inventory_levels as l', 'l.id', '=', 'r.inventory_level_id')->join('orders as o', 'o.id', '=', 'r.order_id')
            ->where('l.material_id', $materialId)->whereNull('r.closed_at')->groupBy('o.id', 'o.order_number')->orderBy('o.id')
            ->selectRaw('o.order_number, sum(r.quantity - r.consumed_qty - r.released_qty) as open_qty')->get()
            ->map(static fn (object $row): array => ['order_number' => (string) $row->order_number, 'quantity' => (int) $row->open_qty])->all());
    }

    public function summary(int $materialId): string
    {
        return implode(', ', array_column($this->of($materialId), 'order_number'));
    }
}
