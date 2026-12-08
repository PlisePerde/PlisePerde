<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Data\Inventory\MovementSource;
use App\Enums\InventoryMovementReason;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Exceptions\Inventory\InventoryOperationException;
use App\Models\InventoryLevel;
use App\Models\InventoryReservation;
use App\Models\Material;
use App\Services\Cache\CacheVersions;
use App\Services\Catalog\Listing\ListingCatalog;
use App\Services\Merchant\MerchantFeeds;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The only writer of inventory levels. Every change is a conditional UPDATE plus an append-only movement row
 * in one transaction; a repeated operation key is a no-op (SIP-03, SIP-05, docs/03-domain/inventory.md). It is also the
 * only writer of lot balances: every physical change moves them in the same transaction (STK-30, LotBalances).
 * Locks follow STK-38: reservations (by id), then levels (by material id), then lots.
 */
final readonly class InventoryLedger
{
    /** Reasons a mistake of which is corrected by an opposite movement of the same reason (STK-11). */
    private const array REVERSIBLE = ['opening_balance', 'goods_receipt', 'production_waste', 'count_adjustment', 'salvage_adjustment', 'supplier_return'];

    public function __construct(private LotBalances $lots = new LotBalances) {}

    public function ensureLevel(Material $material): InventoryLevel
    {
        return InventoryLevel::query()->firstOrCreate(['material_id' => $material->id], ['on_hand_qty' => 0, 'reserved_qty' => 0, 'version' => 1]);
    }

    /**
     * The level row of the material, locked until the surrounding transaction ends. A path that also locks the material or
     * a lot calls this first (STK-38).
     */
    public function lockLevel(Material $material): InventoryLevel
    {
        return $this->lockLevelOf($material->id);
    }

    private function lockLevelOf(int $materialId): InventoryLevel
    {
        InventoryLevel::query()->firstOrCreate(['material_id' => $materialId], ['on_hand_qty' => 0, 'reserved_qty' => 0, 'version' => 1]);

        return InventoryLevel::query()->where('material_id', $materialId)->lockForUpdate()->firstOrFail();
    }

    /**
     * Locks everything a multi-material change will touch, in the global order (STK-38): the reservations by id first, then the
     * levels by ascending material id. Call it inside the surrounding transaction before the first change.
     *
     * @param  list<int>  $reservationIds
     * @param  list<int>  $materialIds
     */
    public function lockForChange(array $reservationIds, array $materialIds = []): void
    {
        if ($reservationIds !== []) {
            $levelIds = InventoryReservation::query()->whereKey($reservationIds)->orderBy('id')->lockForUpdate()->pluck('inventory_level_id');
            $materialIds = [...$materialIds, ...DB::table('inventory_levels')->whereIn('id', $levelIds->unique()->all())->pluck('material_id')->map(static fn (mixed $id): int => (int) $id)->all()];
        }

        $materialIds = array_values(array_unique($materialIds));
        sort($materialIds);

        foreach ($materialIds as $materialId) {
            $this->lockLevelOf($materialId);
        }
    }

    /**
     * Releases the open part of several reservations, locked in the global order.
     *
     * @param  Collection<int, InventoryReservation>  $reservations
     * @param  Closure(InventoryReservation): string  $operationKey
     */
    public function releaseAll(Collection $reservations, Closure $operationKey, ?MovementSource $source = null): void
    {
        $this->atomic(function () use ($reservations, $operationKey, $source): void {
            $this->lockForChange(array_values($reservations->map(static fn (InventoryReservation $reservation): int => $reservation->id)->all()));

            foreach ($reservations->sortBy('id') as $reservation) {
                $this->release($reservation, $operationKey($reservation), $source);
            }
        });
    }

    /**
     * Adds stock (opening balance, goods receipt, return restock, positive count correction). For a lot-tracked material
     * the lot is resolved by LotBalances::receive; $originOrderItemId is the order line a returned quantity was made for.
     */
    public function receive(Material $material, int $quantity, InventoryMovementReason $reason, string $operationKey, ?int $lotId = null, ?int $actorId = null, ?string $note = null, ?string $newLotCode = null, ?int $originOrderItemId = null, ?MovementSource $source = null): void
    {
        $this->assertPositive($quantity);

        $this->atomic(function () use ($material, $quantity, $reason, $operationKey, $lotId, $actorId, $note, $newLotCode, $originOrderItemId, $source): void {
            if ($this->alreadyApplied($operationKey, $material->id, $reason, $quantity)) {
                return;
            }

            $level = $this->lockLevel($material);
            $this->shift($level, $quantity, 0);
            $current = Material::query()->findOrFail($material->id);
            $lotId = $this->lots->receive($current, $quantity, $reason, $operationKey, $lotId, $newLotCode, $originOrderItemId);
            // Goods that come back to the shelf are valued like an issue, with the average cost at this moment, so stock value and margin are not blind to them (C-010).
            $unitCost = $reason === InventoryMovementReason::ReturnRestock ? $current->cost_numerator_minor : null;
            $this->record($level, $reason, $operationKey, $quantity, 0, null, $lotId, $actorId, $note, $unitCost, $source);
        });
    }

    /**
     * Removes unreserved stock (negative count correction, waste, supplier return); fails when it would eat into reservations
     * or when the named lot (or, with $unlottedOnly, the unlotted stock) is too small. Without a lot the quantity may leave
     * several lots; each part gets its own movement row, keyed "{key}", "{key}#1", ...
     */
    public function withdraw(Material $material, int $quantity, InventoryMovementReason $reason, string $operationKey, ?int $lotId = null, ?int $actorId = null, ?string $note = null, bool $unlottedOnly = false, ?MovementSource $source = null): void
    {
        $this->assertPositive($quantity);

        $this->atomic(function () use ($material, $quantity, $reason, $operationKey, $lotId, $actorId, $note, $unlottedOnly, $source): void {
            if ($this->alreadyApplied($operationKey, $material->id, $reason, -$quantity)) {
                return;
            }

            $level = $this->lockLevel($material);
            $updated = DB::table('inventory_levels')->where('id', $level->id)
                ->whereRaw('on_hand_qty - reserved_qty >= ?', [$quantity])
                ->decrement('on_hand_qty', $quantity, ['version' => DB::raw('version + 1'), 'updated_at' => now()]);

            if ($updated !== 1) {
                throw InsufficientStockException::forMaterial($material->id, $quantity);
            }

            // Waste is valued like an issue, with the average cost at this moment (SAT-29).
            $unitCost = $reason === InventoryMovementReason::ProductionWaste ? Material::query()->findOrFail($material->id)->cost_numerator_minor : null;

            foreach ($this->lots->take($level, $quantity, $lotId, $unlottedOnly) as $index => $part) {
                $this->record($level, $reason, $this->partKey($operationKey, $index), -$part['quantity'], 0, null, $part['lot_id'], $actorId, $note, $unitCost, $source);
            }
        });
    }

    /**
     * Corrects a wrong physical movement with the opposite one of the same reason and lot, linked by `reverses_movement_id`
     * (STK-11). A movement is reversed at most once; taking stock back fails when it is reserved or its lot no longer holds it.
     */
    public function reverse(int $movementId, string $operationKey, ?int $actorId, string $note, ?MovementSource $source = null): void
    {
        $this->atomic(function () use ($movementId, $operationKey, $actorId, $note, $source): void {
            $original = DB::table('inventory_movements')->where('id', $movementId)->first();

            if ($original === null || ! in_array($original->reason, self::REVERSIBLE, true) || (int) $original->delta_on_hand === 0
                || $original->reverses_movement_id !== null || DB::table('inventory_movements')->where('reverses_movement_id', $movementId)->exists()) {
                if (DB::table('inventory_movements')->where('operation_key', $operationKey)->where('reverses_movement_id', $movementId)->exists()) {
                    return;
                }

                throw InventoryOperationException::notReversible($movementId);
            }

            $material = Material::query()->findOrFail((int) $original->material_id);
            $reason = InventoryMovementReason::from((string) $original->reason);
            $delta = (int) $original->delta_on_hand;
            $lotId = $original->material_lot_id === null ? null : (int) $original->material_lot_id;

            if ($delta > 0) {
                $this->withdraw($material, $delta, $reason, $operationKey, $lotId, $actorId, $note, $lotId === null, $source);
            } else {
                $this->receive($material, -$delta, $reason, $operationKey, $lotId, $actorId, $note, source: $source);
            }

            DB::table('inventory_movements')->where('operation_key', $operationKey)->update(['reverses_movement_id' => $movementId]);
        });
    }

    /**
     * Gives an issue of goods that were never altered back to the shelf (STK-02a): the opposite movement of the same reason, lot,
     * reservation and cost, linked by `reverses_movement_id` (STK-11), so consumption and cost sums net to nothing. The
     * reservation stays closed. An issue is returned at most once. A cut material never comes back this way (SPR-23).
     */
    public function returnIssue(int $movementId, string $operationKey, string $note): void
    {
        $this->atomic(function () use ($movementId, $operationKey, $note): void {
            $original = DB::table('inventory_movements')->where('id', $movementId)->lockForUpdate()->first();

            if ($original === null || $original->reason !== InventoryMovementReason::ProductionIssue->value || (int) $original->delta_on_hand >= 0 || $original->production_job_id !== null) {
                throw InventoryOperationException::notReversible($movementId);
            }

            if (DB::table('inventory_movements')->where('reverses_movement_id', $movementId)->exists()) {
                return;
            }

            $level = $this->lockLevelOf((int) $original->material_id);
            $quantity = -(int) $original->delta_on_hand;
            $lotId = $original->material_lot_id === null ? null : (int) $original->material_lot_id;
            $this->shift($level, $quantity, 0);

            if ($lotId !== null) {
                $this->lots->receive(Material::query()->findOrFail($level->material_id), $quantity, InventoryMovementReason::ProductionIssue, $operationKey, $lotId, null, null);
            }

            $this->record($level, InventoryMovementReason::ProductionIssue, $operationKey, $quantity, 0, $original->reservation_id === null ? null : (int) $original->reservation_id, $lotId, null, $note,
                $original->unit_cost_numerator_minor === null ? null : (int) $original->unit_cost_numerator_minor);
            DB::table('inventory_movements')->where('operation_key', $operationKey)->update(['reverses_movement_id' => $movementId]);
        });
    }

    /**
     * Reserves stock for an order line: succeeds only while on_hand - reserved covers the quantity.
     */
    public function reserve(Material $material, int $orderId, int $orderItemId, int $quantity, CarbonInterface $expiresAt, string $operationKey): InventoryReservation
    {
        $this->assertPositive($quantity);

        return $this->atomic(function () use ($material, $orderId, $orderItemId, $quantity, $expiresAt, $operationKey): InventoryReservation {
            $level = $this->lockLevel($material);

            $existing = InventoryReservation::query()->where('order_item_id', $orderItemId)->where('inventory_level_id', $level->id)->first();

            if ($existing !== null && $this->alreadyApplied($operationKey, $material->id, InventoryMovementReason::Reservation, null, $quantity)) {
                return $existing;
            }

            $updated = DB::table('inventory_levels')->where('id', $level->id)
                ->whereRaw('on_hand_qty - reserved_qty >= ?', [$quantity])
                ->increment('reserved_qty', $quantity, ['version' => DB::raw('version + 1'), 'updated_at' => now()]);

            if ($updated !== 1) {
                throw InsufficientStockException::forMaterial($material->id, $quantity);
            }

            $reservation = InventoryReservation::query()->create([
                'order_id' => $orderId,
                'order_item_id' => $orderItemId,
                'inventory_level_id' => $level->id,
                'quantity' => $quantity,
                'expires_at' => $expiresAt,
            ]);

            $this->record($level, InventoryMovementReason::Reservation, $operationKey, 0, $quantity, $reservation->id);

            return $reservation;
        });
    }

    /**
     * Locks the stock rows of several materials in one statement, in ascending material order (DBA-07, DBA-17), before the first
     * of them is reserved: two checkouts sharing materials cannot then deadlock on them.
     *
     * @param  list<int>  $materialIds
     */
    public function lockLevels(array $materialIds): void
    {
        sort($materialIds);
        InventoryLevel::query()->whereIn('material_id', array_values(array_unique($materialIds)))->orderBy('material_id')->lockForUpdate()->pluck('id');
    }

    /**
     * Changes the size of an open, untouched reservation (an order line's recipe changed after the on-site measurement). Growing needs free
     * stock; shrinking frees the difference. A repeated operation key is a no-op.
     *
     * @throws InsufficientStockException when the extra quantity is not free
     */
    public function resize(InventoryReservation $reservation, int $quantity, string $operationKey): void
    {
        $this->assertPositive($quantity);

        $this->atomic(function () use ($reservation, $quantity, $operationKey): void {
            if ($this->alreadyApplied($operationKey, $this->materialIdOf($reservation))) {
                return;
            }

            $fresh = InventoryReservation::query()->lockForUpdate()->findOrFail($reservation->id);
            $delta = $quantity - $fresh->quantity;

            if ($delta === 0 || $fresh->closed_at !== null || $fresh->consumed_qty > 0 || $fresh->released_qty > 0) {
                return;
            }

            $level = InventoryLevel::query()->lockForUpdate()->findOrFail($fresh->inventory_level_id);

            if ($delta > 0 && $level->on_hand_qty - $level->reserved_qty < $delta) {
                throw InsufficientStockException::forMaterial($level->material_id, $delta);
            }

            $this->shift($level, 0, $delta);
            $fresh->forceFill(['quantity' => $quantity])->save();
            $this->record($level, $delta > 0 ? InventoryMovementReason::Reservation : InventoryMovementReason::ReservationRelease, $operationKey, 0, $delta, $fresh->id);
        });
    }

    /**
     * Returns the open part of a reservation to the free stock (expiry, cancellation).
     */
    public function release(InventoryReservation $reservation, string $operationKey, ?MovementSource $source = null): void
    {
        $this->atomic(function () use ($reservation, $operationKey, $source): void {
            if ($this->alreadyApplied($operationKey, $this->materialIdOf($reservation), InventoryMovementReason::ReservationRelease)) {
                return;
            }

            $fresh = InventoryReservation::query()->lockForUpdate()->findOrFail($reservation->id);
            $remaining = $fresh->remaining();

            if ($remaining === 0) {
                return;
            }

            $level = InventoryLevel::query()->lockForUpdate()->findOrFail($fresh->inventory_level_id);
            $this->shift($level, 0, -$remaining);
            $fresh->forceFill(['released_qty' => $fresh->released_qty + $remaining, 'closed_at' => now()])->save();
            $this->record($level, InventoryMovementReason::ReservationRelease, $operationKey, 0, -$remaining, $fresh->id, source: $source);
        });
    }

    /**
     * Releases a reservation only if it is still open, unallocated and past its expiry once the row is locked.
     */
    public function releaseIfStillExpired(InventoryReservation $reservation, string $operationKey): bool
    {
        return $this->atomic(function () use ($reservation, $operationKey): bool {
            $fresh = InventoryReservation::query()->lockForUpdate()->find($reservation->id);

            if ($fresh === null || $fresh->closed_at !== null || $fresh->allocated_at !== null || $fresh->expires_at->isFuture()) {
                return false;
            }

            $this->release($fresh, $operationKey);

            return true;
        });
    }

    /**
     * Marks the reservation as backed by a confirmed payment so expiry no longer frees it.
     */
    public function allocate(InventoryReservation $reservation): void
    {
        DB::table('inventory_reservations')->where('id', $reservation->id)->whereNull('closed_at')->update(['allocated_at' => now(), 'updated_at' => now()]);
    }

    /**
     * Allocates every open, not yet allocated reservation of a paid (or confirmed) order. Other modules never write the
     * reservation table themselves (MIM-12); the caller's transaction holds the order lock.
     */
    public function allocateOrder(int $orderId, CarbonInterface $at): void
    {
        DB::table('inventory_reservations')->where('order_id', $orderId)->whereNull('closed_at')->whereNull('allocated_at')->update(['allocated_at' => $at, 'updated_at' => $at]);
    }

    /**
     * Moves the deadline of the order's unallocated open reservations, e.g. when the payment deadline is extended.
     */
    public function extendOrderHolds(int $orderId, CarbonInterface $until): void
    {
        DB::table('inventory_reservations')->where('order_id', $orderId)->whereNull('closed_at')->whereNull('allocated_at')->update(['expires_at' => $until, 'updated_at' => now()]);
    }

    /**
     * Turns reserved stock into consumed stock when production issues the material. A lot-tracked material is cut from the
     * named lot, or without one from unlotted stock only (STK-32).
     */
    public function consume(InventoryReservation $reservation, int $quantity, string $operationKey, ?int $lotId = null, ?MovementSource $source = null): void
    {
        $this->assertPositive($quantity);

        $this->atomic(function () use ($reservation, $quantity, $operationKey, $lotId, $source): void {
            if ($this->alreadyApplied($operationKey, $this->materialIdOf($reservation), InventoryMovementReason::ProductionIssue, -$quantity)) {
                return;
            }

            $fresh = InventoryReservation::query()->lockForUpdate()->findOrFail($reservation->id);

            $level = InventoryLevel::query()->lockForUpdate()->findOrFail($fresh->inventory_level_id);

            if ($quantity > $fresh->remaining()) {
                throw InsufficientStockException::forMaterial($level->material_id, $quantity);
            }

            $material = DB::table('materials')->where('id', $level->material_id)->first(['has_lot_tracking', 'cost_numerator_minor']);
            $parts = $this->lots->take($level, $quantity, $lotId, (bool) $material?->has_lot_tracking);
            $this->shift($level, -$quantity, -$quantity);

            $consumed = $fresh->consumed_qty + $quantity;
            $fresh->forceFill([
                'consumed_qty' => $consumed,
                'closed_at' => $consumed + $fresh->released_qty === $fresh->quantity ? now() : null,
            ])->save();

            foreach ($parts as $index => $part) {
                $this->record($level, InventoryMovementReason::ProductionIssue, $this->partKey($operationKey, $index), -$part['quantity'], -$part['quantity'], $fresh->id, $part['lot_id'], unitCost: $material?->cost_numerator_minor, source: $source);
            }
        });
    }

    /**
     * Unconditional shift for paths that already verified the bounds under a row lock; the CHECK constraints stay the last guard.
     */
    private function shift(InventoryLevel $level, int $onHand, int $reserved): void
    {
        DB::table('inventory_levels')->where('id', $level->id)->incrementEach(
            ['on_hand_qty' => $onHand, 'reserved_qty' => $reserved],
            ['version' => DB::raw('version + 1'), 'updated_at' => now()],
        );
    }

    private function record(InventoryLevel $level, InventoryMovementReason $reason, string $operationKey, int $onHand, int $reserved, ?int $reservationId = null, ?int $lotId = null, ?int $actorId = null, ?string $note = null, ?int $unitCost = null, ?MovementSource $source = null): void
    {
        // Listings show "in stock", so their snapshots are rebuilt once the stock change is committed (listing-filters.md §9).
        DB::afterCommit(static fn (): int => app(CacheVersions::class)->bump(ListingCatalog::CACHE_GROUP));
        // Stock decides `availability` in the feeds; the queued refresh coalesces a burst of movements (§3.2).
        app(MerchantFeeds::class)->queue();

        DB::table('inventory_movements')->insert([
            'inventory_level_id' => $level->id,
            'material_id' => $level->material_id,
            'material_lot_id' => $lotId,
            'reservation_id' => $reservationId,
            'operation_key' => $operationKey,
            'reason' => $reason->value,
            'delta_on_hand' => $onHand,
            'delta_reserved' => $reserved,
            'actor_user_id' => $actorId,
            'note' => $note,
            'unit_cost_numerator_minor' => $unitCost,
            'goods_receipt_item_id' => $source?->goodsReceiptItemId,
            'production_job_id' => $source?->productionJobId,
            'return_item_id' => $source?->returnItemId,
            'occurred_at' => now(),
            'created_at' => now(),
        ]);
    }

    private function partKey(string $operationKey, int $index): string
    {
        return $index === 0 ? $operationKey : $operationKey.'#'.$index;
    }

    /**
     * Whether the operation was applied before. A key that was used for another material, another reason or another quantity
     * is a different operation and is refused instead of being swallowed (STK-10). A quantity of null is not compared (a
     * release or resize takes what is open at the time).
     */
    private function alreadyApplied(string $operationKey, int $materialId, ?InventoryMovementReason $reason = null, ?int $onHand = null, ?int $reserved = null): bool
    {
        // The rows of one operation: the key itself and its "key#1" … parts; '$' is the character after '#'.
        $rows = DB::table('inventory_movements')->where('operation_key', $operationKey)
            ->orWhere(static fn (Builder $parts) => $parts->where('operation_key', '>=', $operationKey.'#')->where('operation_key', '<', $operationKey.'$'))
            ->get(['material_id', 'reason', 'delta_on_hand', 'delta_reserved']);

        if ($rows->isEmpty()) {
            return false;
        }

        $matches = $rows->every(static fn (object $row): bool => (int) $row->material_id === $materialId && (! $reason instanceof InventoryMovementReason || $row->reason === $reason->value))
            && ($onHand === null || (int) $rows->sum('delta_on_hand') === $onHand)
            && ($reserved === null || (int) $rows->sum('delta_reserved') === $reserved);

        return $matches ? true : throw InventoryOperationException::keyReused($operationKey);
    }

    private function materialIdOf(InventoryReservation $reservation): int
    {
        return (int) DB::table('inventory_levels')->where('id', $reservation->inventory_level_id)->value('material_id');
    }

    /**
     * One stock change in one transaction, retried when the engine reports a deadlock or a locked database.
     *
     * @template T
     *
     * @param  Closure(): T  $change
     * @return T
     */
    private function atomic(Closure $change): mixed
    {
        return DB::transaction($change, max(1, config()->integer('inventory.transaction_attempts')));
    }

    private function assertPositive(int $quantity): void
    {
        if ($quantity <= 0 || $quantity > config()->integer('inventory.max_quantity')) {
            throw new \InvalidArgumentException('Quantity must be positive and within the stock limit.');
        }
    }
}
