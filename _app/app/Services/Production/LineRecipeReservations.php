<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Data\Production\ResolvedRecipe;
use App\Enums\OrderStatus;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Models\InventoryReservation;
use App\Models\Material;
use App\Models\Order;
use App\Services\Inventory\InventoryLedger;
use App\Services\Inventory\SupplyLeadTime;
use App\Services\Purchasing\BackorderAllocator;
use App\Settings\InventorySettings;
use Illuminate\Support\Facades\DB;

/**
 * Brings an order line's material reservations to a newly resolved recipe with the difference only: what is no longer needed
 * is released, what grows is reserved, and with backorders on a missing quantity waits as a shortage (STK-34). It also
 * stores the new recipe copy on the line. Used by the measurement approval and the recipe recalculation (URT-07).
 */
final readonly class LineRecipeReservations
{
    public function __construct(private InventoryLedger $ledger, private InventorySettings $inventory, private BackorderAllocator $backorders, private SupplyLeadTime $leadTime) {}

    /**
     * Call it inside the surrounding transaction.
     *
     * @throws InsufficientStockException when extra material is not free and backorders are off
     */
    public function replace(Order $order, int $itemId, ResolvedRecipe $recipe, string $keyPrefix): void
    {
        DB::table('order_items')->where('id', $itemId)->update(['bill_of_materials_id' => $recipe->billOfMaterialsId, 'production_snapshot' => json_encode($recipe->toSnapshot(), JSON_THROW_ON_ERROR)]);

        /** @var array<int, InventoryReservation> $open material_id => the line's open reservation of it */
        $open = [];
        $held = InventoryReservation::query()->where('order_item_id', $itemId)->whereNull('closed_at')->orderBy('id')->get();
        $this->ledger->lockForChange(array_values($held->map(static fn (InventoryReservation $reservation): int => $reservation->id)->all()), array_keys($recipe->materials));

        foreach ($held as $reservation) {
            $open[(int) DB::table('inventory_levels')->where('id', $reservation->inventory_level_id)->value('material_id')] = $reservation;
        }

        foreach ($open as $materialId => $reservation) {
            if (! isset($recipe->materials[$materialId])) {
                $this->ledger->release($reservation, $keyPrefix.':release:'.$materialId);
            }
        }

        foreach ($recipe->materials as $materialId => $quantity) {
            $reservation = $open[$materialId] ?? null;
            $extra = $reservation === null ? $quantity : $quantity - $reservation->quantity;

            try {
                if ($reservation === null) {
                    $this->reserveNew($order, $itemId, $materialId, $quantity, $keyPrefix.':reserve:'.$materialId);
                    $this->cancelOpenShortage($itemId, $materialId);
                } elseif ($quantity !== $reservation->quantity) {
                    $this->ledger->resize($reservation, $quantity, $keyPrefix.':resize:'.$materialId);
                    $this->cancelOpenShortage($itemId, $materialId);
                }
            } catch (InsufficientStockException $exception) {
                if (! $this->inventory->allow_backorder) {
                    throw $exception;
                }

                $this->recordShortage($order->id, $itemId, $materialId, $extra);
            }
        }

        // A material the new recipe no longer uses leaves no waiting shortage behind.
        DB::table('material_shortages')->where('order_item_id', $itemId)->where('status', 'open')->whereNotIn('material_id', array_keys($recipe->materials))
            ->update(['status' => 'cancelled', 'updated_at' => now()]);
    }

    /**
     * The line's reservation now holds what the recipe needs, so the shortage written for the missing part is stale.
     */
    private function cancelOpenShortage(int $itemId, int $materialId): void
    {
        DB::table('material_shortages')->where('order_item_id', $itemId)->where('material_id', $materialId)->where('status', 'open')->update(['status' => 'cancelled', 'updated_at' => now()]);
    }

    private function reserveNew(Order $order, int $itemId, int $materialId, int $quantity, string $key): void
    {
        $reservation = $this->ledger->reserve(Material::query()->findOrFail($materialId), $order->id, $itemId, $quantity, $order->payment_due_at ?? now()->addDay(), $key);

        if ($order->status !== OrderStatus::PendingPayment) {
            $this->ledger->allocate($reservation);
        }
    }

    private function recordShortage(int $orderId, int $itemId, int $materialId, int $missing): void
    {
        $existing = DB::table('material_shortages')->where('order_item_id', $itemId)->where('material_id', $materialId)->first();

        if ($existing === null) {
            $this->backorders->record($orderId, $itemId, $materialId, $missing, $this->leadTime->daysFor($materialId));

            return;
        }

        // $missing is the whole part the held reservation lacks, recomputed on every run: it replaces the stored amount, it is never added to it.
        DB::table('material_shortages')->where('id', $existing->id)->update(['quantity' => $missing, 'status' => 'open', 'covered_at' => null, 'updated_at' => now()]);
    }
}
