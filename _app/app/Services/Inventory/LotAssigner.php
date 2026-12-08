<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Enums\InventoryMovementReason;
use App\Exceptions\Production\ProductionJobException;
use App\Models\InventoryLevel;
use App\Models\InventoryReservation;
use App\Models\Material;
use Illuminate\Support\Facades\DB;

/**
 * Picks the lot a line is cut from (STK-31…STK-33, Q-49): one lot covers the whole need of the line, the lot the order
 * already uses comes first, otherwise the oldest one. Sales are not limited by lots; only the cut is.
 * Locks the reservation, the level and the lots in that order (STK-38).
 */
final readonly class LotAssigner
{
    public function __construct(private LotBalances $balances = new LotBalances) {}

    /**
     * @return int|null the lot to cut from; null when the material is not lot tracked, or its lots do not account for the need
     *                  and the unlotted stock (e.g. an opening balance) covers all of it
     *
     * @throws ProductionJobException when no single lot covers the need, although the lots hold it in total or the unlotted
     *                                stock is too small as well (STK-32)
     */
    public function assign(InventoryReservation $reservation, int $quantity): ?int
    {
        InventoryReservation::query()->whereKey($reservation->id)->lockForUpdate()->first();
        $level = InventoryLevel::query()->whereKey($reservation->inventory_level_id)->lockForUpdate()->first();
        $material = $level === null ? null : Material::query()->whereKey($level->material_id)->first();

        if ($level === null || $material === null || ! $material->has_lot_tracking) {
            return null;
        }

        $all = $this->balances->lockedLots($material->id);
        $lots = $all->filter(static fn (object $lot): bool => ! $lot->is_closed && (int) $lot->on_hand_qty > 0)->sortBy([['received_at', 'asc'], ['id', 'asc']]);
        $covering = $lots->filter(static fn (object $lot): bool => (int) $lot->on_hand_qty >= $quantity);

        if ($covering->isEmpty()) {
            if ((int) $lots->sum('on_hand_qty') < $quantity && $level->on_hand_qty - (int) $all->sum('on_hand_qty') >= $quantity) {
                return null;
            }

            throw ProductionJobException::lotFragmented($material->code_key);
        }

        $usedByOrder = DB::table('inventory_movements as m')
            ->join('inventory_reservations as r', 'r.id', '=', 'm.reservation_id')
            ->where('r.order_id', $reservation->order_id)
            ->where('m.material_id', $material->id)
            ->where('m.reason', InventoryMovementReason::ProductionIssue->value)
            ->whereIn('m.material_lot_id', $covering->pluck('id')->all())
            ->value('m.material_lot_id');

        return (int) ($usedByOrder ?? $covering->first()->id);
    }
}
