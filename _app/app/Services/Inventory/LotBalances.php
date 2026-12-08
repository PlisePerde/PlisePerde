<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Enums\InventoryMovementReason;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Models\InventoryLevel;
use App\Models\Material;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use stdClass;

/**
 * Lot balances of one material, kept in step with its stock level (STK-30). Used only by InventoryLedger, inside its
 * transaction and after the level row is locked (STK-38). What no lot holds (on hand minus the lot sum) is the unlotted
 * stock: only an opening balance creates it, and a lot never goes below zero.
 */
final class LotBalances
{
    /** Lot code prefix of stock that came back or turned up without a known lot; it is never mixed into a known one. */
    private const string UNIDENTIFIED_PREFIX = 'UNID-';

    /**
     * The lot an increase of a tracked material goes into: the named one, the one with the given code, the lot a returned
     * line was cut from, or a lot of its own.
     *
     * @return int|null null for stock that stays unlotted (opening balance, untracked material)
     */
    public function receive(Material $material, int $quantity, InventoryMovementReason $reason, string $operationKey, ?int $lotId, ?string $newLotCode, ?int $originOrderItemId): ?int
    {
        if ($lotId === null) {
            if (! $material->has_lot_tracking) {
                return null;
            }

            if ($newLotCode !== null && $newLotCode !== '') {
                $lotId = $this->open($material->id, $newLotCode, $quantity);
            } elseif ($reason === InventoryMovementReason::OpeningBalance) {
                return null;
            } elseif ($reason === InventoryMovementReason::GoodsReceipt) {
                throw new InvalidArgumentException('A goods receipt of a lot-tracked material needs a lot.');
            } else {
                $lotId = $this->originLot($material->id, $originOrderItemId)
                    ?? $this->open($material->id, self::UNIDENTIFIED_PREFIX.substr(hash('sha256', $operationKey), 0, 16), $quantity);
            }
        }

        $updated = DB::table('material_lots')->where('id', $lotId)->where('material_id', $material->id)->increment('on_hand_qty', $quantity, ['updated_at' => now()]);

        if ($updated !== 1) {
            throw new InvalidArgumentException("Lot {$lotId} does not belong to material {$material->id}.");
        }

        return $lotId;
    }

    /**
     * Takes a physical decrease out of the lots. A named lot must hold all of it. Without one the unlotted stock goes
     * first; what is left then leaves the lots oldest first, unless only unlotted stock may be used.
     *
     * @param  InventoryLevel  $level  the locked level as it was before the decrease
     * @return list<array{lot_id: int|null, quantity: int}> one entry per movement row to write
     *
     * @throws InsufficientStockException when the named lot, or the unlotted stock that alone may be used, is too small
     */
    public function take(InventoryLevel $level, int $quantity, ?int $lotId, bool $unlottedOnly = false): array
    {
        $lots = $this->lockedLots($level->material_id);

        if ($lotId !== null) {
            if (! $this->decrement($level->material_id, $lotId, $quantity)) {
                throw InsufficientStockException::forLot($level->material_id, $quantity);
            }

            return [['lot_id' => $lotId, 'quantity' => $quantity]];
        }

        $unlotted = max(0, $level->on_hand_qty - (int) $lots->sum('on_hand_qty'));

        if ($unlottedOnly && $unlotted < $quantity) {
            throw InsufficientStockException::forLot($level->material_id, $quantity);
        }

        $fromUnlotted = min($unlotted, $quantity);
        $allocations = $fromUnlotted > 0 ? [['lot_id' => null, 'quantity' => $fromUnlotted]] : [];
        $open = $quantity - $fromUnlotted;

        foreach ($lots->sortBy([['received_at', 'asc'], ['id', 'asc']]) as $lot) {
            $part = min($open, (int) $lot->on_hand_qty);

            if ($part > 0) {
                $this->decrement($level->material_id, (int) $lot->id, $part);
                $allocations[] = ['lot_id' => (int) $lot->id, 'quantity' => $part];
                $open -= $part;
            }
        }

        if ($open > 0) {
            throw InsufficientStockException::forLot($level->material_id, $quantity);
        }

        return $allocations;
    }

    /**
     * Every lot of the material, locked in ascending id order (STK-38).
     *
     * @return Collection<int, stdClass>
     */
    public function lockedLots(int $materialId): Collection
    {
        return DB::table('material_lots')->where('material_id', $materialId)->orderBy('id')->lockForUpdate()->get(['id', 'on_hand_qty', 'received_at', 'is_closed']);
    }

    private function decrement(int $materialId, int $lotId, int $quantity): bool
    {
        return DB::table('material_lots')->where('id', $lotId)->where('material_id', $materialId)->where('on_hand_qty', '>=', $quantity)
            ->decrement('on_hand_qty', $quantity, ['updated_at' => now()]) === 1;
    }

    /**
     * The lot with this code, opened empty when it is new; the caller adds the stock.
     */
    private function open(int $materialId, string $code, int $quantity): int
    {
        $existing = DB::table('material_lots')->where('material_id', $materialId)->where('lot_code', $code)->lockForUpdate()->value('id');

        return $existing !== null ? (int) $existing : DB::table('material_lots')->insertGetId([
            'material_id' => $materialId, 'lot_code' => $code, 'received_qty' => $quantity, 'on_hand_qty' => 0,
            'received_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function originLot(int $materialId, ?int $orderItemId): ?int
    {
        if ($orderItemId === null) {
            return null;
        }

        $lotId = DB::table('inventory_movements as m')
            ->join('inventory_reservations as r', 'r.id', '=', 'm.reservation_id')
            ->where('r.order_item_id', $orderItemId)->where('m.material_id', $materialId)
            ->where('m.reason', InventoryMovementReason::ProductionIssue->value)->whereNotNull('m.material_lot_id')
            ->orderByDesc('m.id')->value('m.material_lot_id');

        return $lotId === null ? null : (int) $lotId;
    }
}
