<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Models\InventoryReservation;
use App\Services\Inventory\InventoryLedger;
use Carbon\CarbonInterface;

/**
 * The material an order holds: allocated when the order is placed (STK-21), given back when it is cancelled (SPR-21).
 * Only OrderStatusTransitionService calls it, inside the transaction that changes the status. Releasing is idempotent:
 * the ledger keys each release by order and reservation, and a fully released reservation moves nothing.
 */
final readonly class OrderStockHold
{
    public function __construct(private InventoryLedger $ledger) {}

    public function allocate(int $orderId, CarbonInterface $at): void
    {
        $this->ledger->allocateOrder($orderId, $at);
    }

    /**
     * Gives back the unconsumed part of every open reservation; material already issued to the workshop stays consumed (SPR-23).
     */
    public function release(int $orderId): void
    {
        // The ledger locks the levels in the global order before the first release (STK-38, DBA-17).
        $this->ledger->releaseAll(InventoryReservation::query()->where('order_id', $orderId)->whereNull('closed_at')->get(), static fn (InventoryReservation $reservation): string => 'release:order:'.$orderId.':'.$reservation->id);
    }

    /**
     * Whether the order's stock was already given back (ODM-20): a payment found after that cannot place the order, it is closed
     * as expired and the money is returned.
     *
     * Reads with a shared lock on purpose: a plain read inside a transaction that already took its snapshot (the payment row is
     * read before the order lock is awaited) would still see the reservation open after a sweep that won the order lock committed.
     */
    public function wasReleased(int $orderId): bool
    {
        return InventoryReservation::query()->where('order_id', $orderId)->whereNotNull('closed_at')->where('released_qty', '>', 0)->sharedLock()->exists();
    }
}
