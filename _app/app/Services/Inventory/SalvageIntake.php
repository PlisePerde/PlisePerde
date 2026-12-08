<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Enums\InventoryMovementReason;
use App\Enums\OrderStatus;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Models\Material;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Material cut for a cancelled order does not come back by itself (SPR-23): what the workshop can use again is accepted here, by
 * hand, as its own `salvage_adjustment` movement, never more than was issued to that order line.
 */
final readonly class SalvageIntake
{
    private const string KEY_PREFIX = 'salvage:order:';

    public function __construct(private InventoryLedger $ledger, private AuditLogger $audit) {}

    /**
     * Issued and not yet salvaged quantities of the order's lines.
     *
     * @return array<string, array{order_item_id: int, material_id: int, label: string, remaining: int}> keyed "item:material"
     */
    public function candidates(int $orderId): array
    {
        $issued = DB::table('inventory_movements as m')
            ->join('inventory_reservations as r', 'r.id', '=', 'm.reservation_id')
            ->join('materials', 'materials.id', '=', 'm.material_id')
            ->join('order_items as i', 'i.id', '=', 'r.order_item_id')
            ->where('r.order_id', $orderId)->where('m.reason', InventoryMovementReason::ProductionIssue->value)
            ->groupBy('r.order_item_id', 'm.material_id', 'materials.name', 'materials.unit', 'i.product_title_snapshot')
            ->selectRaw('r.order_item_id as item_id, m.material_id as material_id, materials.name as material, materials.unit as unit, i.product_title_snapshot as title, SUM(-m.delta_on_hand) as issued')
            ->get();
        $candidates = [];

        foreach ($issued as $row) {
            $remaining = (int) $row->issued - $this->salvaged($orderId, (int) $row->item_id, (int) $row->material_id);

            if ($remaining > 0) {
                $candidates[$row->item_id.':'.$row->material_id] = ['order_item_id' => (int) $row->item_id, 'material_id' => (int) $row->material_id, 'label' => $row->title.' — '.$row->material.' ('.$row->unit.', ≤ '.$remaining.')', 'remaining' => $remaining];
            }
        }

        return $candidates;
    }

    public function isPossible(Order $order): bool
    {
        return $order->status === OrderStatus::Cancelled && $this->candidates($order->id) !== [];
    }

    /**
     * @throws InvalidArgumentException|InsufficientStockException the order is not cancelled or the quantity is more than was issued
     */
    public function accept(Order $order, string $candidate, int $quantity, string $note, User $actor): void
    {
        DB::transaction(function () use ($order, $candidate, $quantity, $note, $actor): void {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $line = $this->candidates($locked->id)[$candidate] ?? null;

            if ($locked->status !== OrderStatus::Cancelled || $line === null || $quantity <= 0 || $quantity > $line['remaining'] || trim($note) === '') {
                throw new InvalidArgumentException('This salvage quantity cannot be accepted.');
            }

            $key = self::KEY_PREFIX.$locked->id.':item:'.$line['order_item_id'].':'.Str::ulid();
            $this->ledger->receive(Material::query()->findOrFail($line['material_id']), $quantity, InventoryMovementReason::SalvageAdjustment, $key, null, $actor->id, trim($note), originOrderItemId: $line['order_item_id']);
            $this->audit->record('inventory', 'salvage_accepted', 'Salvaged material accepted into stock', ['order' => $locked->public_id, 'material_id' => $line['material_id'], 'quantity' => $quantity], $locked, $actor);
        });
    }

    private function salvaged(int $orderId, int $itemId, int $materialId): int
    {
        return (int) DB::table('inventory_movements')->where('reason', InventoryMovementReason::SalvageAdjustment->value)->where('material_id', $materialId)
            ->where('operation_key', 'like', self::KEY_PREFIX.$orderId.':item:'.$itemId.':%')->sum('delta_on_hand');
    }
}
