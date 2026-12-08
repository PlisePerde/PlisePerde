<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

/**
 * Compares each level with the movement sums and the open reservations, and each lot with its movements and its level
 * (docs/04-database/schema/inventory-production.md §5). Lots may hold less than the level (unlotted stock), never more.
 */
final class StockReconciler
{
    /**
     * @return list<array{material_id: int, check: string, expected: int, actual: int}>
     */
    public function findings(?ConnectionInterface $connection = null): array
    {
        $connection ??= DB::connection();
        $rows = $connection->table('inventory_levels as l')
            ->select('l.material_id', 'l.on_hand_qty', 'l.reserved_qty')
            ->selectRaw('(select coalesce(sum(m.delta_on_hand), 0) from inventory_movements m where m.inventory_level_id = l.id) as ledger_on_hand')
            ->selectRaw('(select coalesce(sum(m.delta_reserved), 0) from inventory_movements m where m.inventory_level_id = l.id) as ledger_reserved')
            ->selectRaw('(select coalesce(sum(r.quantity - r.consumed_qty - r.released_qty), 0) from inventory_reservations r where r.inventory_level_id = l.id) as open_reserved')
            ->get();

        $findings = [];

        foreach ($rows as $row) {
            $checks = [
                'on_hand_vs_ledger' => [(int) $row->ledger_on_hand, (int) $row->on_hand_qty],
                'reserved_vs_ledger' => [(int) $row->ledger_reserved, (int) $row->reserved_qty],
                'reserved_vs_open_reservations' => [(int) $row->open_reserved, (int) $row->reserved_qty],
            ];

            foreach ($checks as $check => [$expected, $actual]) {
                if ($expected !== $actual) {
                    $findings[] = ['material_id' => (int) $row->material_id, 'check' => $check, 'expected' => $expected, 'actual' => $actual];
                }
            }
        }

        return [...$findings, ...$this->lotFindings($connection)];
    }

    /**
     * @return list<array{material_id: int, check: string, expected: int, actual: int}>
     */
    private function lotFindings(ConnectionInterface $connection): array
    {
        $findings = [];

        $drifted = $connection->table('material_lots as t')
            ->select('t.material_id', 't.on_hand_qty')
            ->selectRaw('(select coalesce(sum(m.delta_on_hand), 0) from inventory_movements m where m.material_id = t.material_id and m.material_lot_id = t.id) as ledger_on_hand')
            ->orderBy('t.id')->get();

        foreach ($drifted as $lot) {
            if ((int) $lot->ledger_on_hand !== (int) $lot->on_hand_qty) {
                $findings[] = ['material_id' => (int) $lot->material_id, 'check' => 'lot_vs_ledger', 'expected' => (int) $lot->ledger_on_hand, 'actual' => (int) $lot->on_hand_qty];
            }
        }

        $levels = $connection->table('inventory_levels as l')
            ->select('l.material_id', 'l.on_hand_qty')
            ->selectRaw('(select coalesce(sum(t.on_hand_qty), 0) from material_lots t where t.material_id = l.material_id) as in_lots')
            ->get();

        foreach ($levels as $level) {
            if ((int) $level->in_lots > (int) $level->on_hand_qty) {
                $findings[] = ['material_id' => (int) $level->material_id, 'check' => 'lots_over_on_hand', 'expected' => (int) $level->on_hand_qty, 'actual' => (int) $level->in_lots];
            }
        }

        return $findings;
    }
}
