<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\InventoryReservation;
use App\Services\Orders\PendingOrderExpiry;
use App\Services\Payments\TransferUnderReview;
use Illuminate\Support\Facades\DB;

/**
 * Frees reservations whose payment window passed. Every reservation is decided under the lock of its order, the root every
 * payment, cancellation and expiry serialises on (contract §6): an order with a payment still being resolved or a bank transfer
 * under review keeps its stock (ODM-34, STK-22), and so does an unpaid order whose payment window is open. The ledger re-reads
 * the row, so a payment that allocated it meanwhile wins (T-2.8.06). A capture that arrives after this release finds the stock
 * gone and is compensated (ODM-25).
 */
final readonly class ExpiredReservationReleaser
{
    /**
     * Keyset paging: released rows leave the result set, so offset paging would skip every other page.
     */
    private const int CHUNK_SIZE = 500;

    private const array UNRESOLVED_ATTEMPTS = ['processing', 'unknown', 'requires_action'];

    public function __construct(private InventoryLedger $ledger) {}

    public function release(): int
    {
        $released = 0;

        InventoryReservation::query()
            ->whereNull('allocated_at')
            ->whereNull('closed_at')
            ->where('expires_at', '<', now())
            ->whereNotIn('order_id', TransferUnderReview::orderIds())
            // An unpaid order that may still be paid keeps its stock: PendingOrderExpiry cancels and releases it as a whole (STK-22).
            ->whereNotIn('order_id', PendingOrderExpiry::stillPayableOrderIds())
            ->chunkById(self::CHUNK_SIZE, function ($reservations) use (&$released): void {
                foreach ($reservations as $reservation) {
                    $released += $this->releaseOne($reservation) ? 1 : 0;
                }
            });

        return $released;
    }

    private function releaseOne(InventoryReservation $reservation): bool
    {
        return DB::transaction(function () use ($reservation): bool {
            DB::table('orders')->where('id', $reservation->order_id)->lockForUpdate()->value('id');

            if (TransferUnderReview::exists($reservation->order_id) || DB::table('payment_attempts')->where('order_id', $reservation->order_id)->whereIn('status', self::UNRESOLVED_ATTEMPTS)->exists()) {
                return false;
            }

            return $this->ledger->releaseIfStillExpired($reservation, 'expire:'.$reservation->id);
        });
    }
}
