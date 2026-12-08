<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Enums\OrderStatus;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Models\Material;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\InventoryLedger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Covers backordered material lines (Q-60) once stock arrives: open shortages of the material are served oldest first, each one
 * in full or not at all, and a shortage that cannot be served stops the queue so a later small order never overtakes an older
 * large one. A shortage of an order that is no longer alive is cancelled instead of served.
 */
final readonly class BackorderAllocator
{
    public function __construct(private InventoryLedger $ledger, private AuditLogger $audit) {}

    /**
     * @param  list<int>  $receivedItemIds  purchase order lines just received: shortages pegged to them are served first (K-03)
     * @return int number of shortages covered
     */
    public function allocate(int $materialId, array $receivedItemIds = []): int
    {
        // The material row is locked, so two simultaneous calls serve the queue one after the other and no shortage is covered twice.
        return DB::transaction(function () use ($materialId, $receivedItemIds): int {
            $material = Material::query()->whereKey($materialId)->lockForUpdate()->firstOrFail();
            $covered = 0;

            $queue = DB::table('material_shortages')->where('material_id', $materialId)->where('status', 'open')->orderBy('id')->get();

            // Pegged shortages of the received lines go to the front; the sort is stable, so each group keeps its oldest-first order.
            $queue = $queue->sortBy(static fn (object $row): int => in_array($row->purchase_order_item_id, $receivedItemIds, true) ? 0 : 1)->values();

            foreach ($queue as $shortage) {
                $order = DB::table('orders')->where('id', $shortage->order_id)->first(['status', 'payment_due_at']);

                if ($order === null || ! in_array($order->status, OrderStatus::unpackedValues(), true)) {
                    DB::table('material_shortages')->where('id', $shortage->id)->update(['status' => 'cancelled', 'updated_at' => now()]);

                    continue;
                }

                $paid = $order->status !== OrderStatus::PendingPayment->value;
                $expiresAt = $order->payment_due_at === null ? now()->addDay() : Carbon::parse($order->payment_due_at);

                try {
                    $reservation = $this->ledger->reserve($material, (int) $shortage->order_id, (int) $shortage->order_item_id, (int) $shortage->quantity, $expiresAt, 'reserve:backorder:'.$shortage->id);
                } catch (InsufficientStockException) {
                    break;
                }

                if ($paid) {
                    $this->ledger->allocate($reservation);
                }

                DB::table('material_shortages')->where('id', $shortage->id)->update(['status' => 'covered', 'covered_at' => now(), 'updated_at' => now()]);
                $this->audit->record('purchasing', 'backorder_covered', 'Backordered shortage covered', [
                    'shortage_id' => (int) $shortage->id, 'order_id' => (int) $shortage->order_id, 'material_id' => $materialId, 'quantity' => (int) $shortage->quantity, 'allocated' => $paid,
                ]);
                $covered++;
            }

            return $covered;
        });
    }

    /**
     * Pegs an open shortage to a purchase order line of the same material (K-03); false when either side no longer fits.
     */
    public function peg(int $shortageId, int $purchaseOrderItemId): bool
    {
        return DB::transaction(function () use ($shortageId, $purchaseOrderItemId): bool {
            $shortage = DB::table('material_shortages')->where('id', $shortageId)->where('status', 'open')->lockForUpdate()->first(['material_id']);
            $line = DB::table('purchase_order_items')->where('id', $purchaseOrderItemId)->first(['material_id']);

            if ($shortage === null || $line === null || (int) $shortage->material_id !== (int) $line->material_id) {
                return false;
            }

            DB::table('material_shortages')->where('id', $shortageId)->update(['purchase_order_item_id' => $purchaseOrderItemId, 'updated_at' => now()]);
            $this->audit->record('purchasing', 'shortage_pegged', 'Shortage pegged to a purchase order line', ['shortage_id' => $shortageId, 'purchase_order_item_id' => $purchaseOrderItemId]);

            return true;
        });
    }

    /**
     * Cancels one open shortage; false when it is no longer open (someone else covered or cancelled it first).
     */
    public function cancel(int $shortageId): bool
    {
        return DB::table('material_shortages')->where('id', $shortageId)->where('status', 'open')->update(['status' => 'cancelled', 'updated_at' => now()]) === 1;
    }

    /**
     * Records a line the stock could not cover (one row per order line and material, enforced by the unique key).
     */
    public function record(int $orderId, int $orderItemId, int $materialId, int $quantity, int $leadDays): void
    {
        DB::table('material_shortages')->insert([
            'order_id' => $orderId, 'order_item_id' => $orderItemId, 'material_id' => $materialId, 'quantity' => $quantity,
            'lead_days' => $leadDays, 'expected_date' => now()->addDays($leadDays)->toDateString(), 'status' => 'open',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
