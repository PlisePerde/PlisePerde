<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Data\Inventory\MovementSource;
use App\Enums\InventoryMovementReason;
use App\Enums\ProductType;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Exceptions\Production\ProductionJobException;
use App\Models\InventoryReservation;
use App\Services\Inventory\InventoryLedger;
use App\Services\Inventory\LotAssigner;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The cut of one order line (STK-25, STK-26, URT-17): each reserved material is issued with the quantity actually cut.
 * Less than reserved releases the rest; more first grows the reservation and fails when the extra is not free, so no issue
 * ever happens without a reservation. Lots are assigned per STK-32; a second lot of one material in one order is reported
 * back as a shade warning (STK-33).
 */
final readonly class MaterialCut
{
    public function __construct(private InventoryLedger $ledger, private LotAssigner $lots) {}

    /**
     * The open reservations of a line with their material, for the cut form: material id => [code, unit, reserved].
     *
     * @return array<int, array{code: string, unit: string, quantity: int}>
     */
    public function planned(int $orderId, int $itemId): array
    {
        $rows = [];

        foreach (DB::table('inventory_reservations as r')->join('inventory_levels as l', 'l.id', '=', 'r.inventory_level_id')->join('materials as m', 'm.id', '=', 'l.material_id')
            ->where('r.order_id', $orderId)->where('r.order_item_id', $itemId)->whereNull('r.closed_at')->orderBy('m.id')
            ->get(['m.id', 'm.code_key', 'm.unit', 'r.quantity', 'r.consumed_qty', 'r.released_qty']) as $row) {
            $rows[(int) $row->id] = ['code' => (string) $row->code_key, 'unit' => (string) $row->unit, 'quantity' => (int) $row->quantity - (int) $row->consumed_qty - (int) $row->released_qty];
        }

        return $rows;
    }

    /**
     * @param  array<int, int>  $actual  material id => quantity cut; a material left out is cut as reserved
     * @return list<string> codes of materials the order now holds from more than one lot
     */
    public function issue(int $orderId, int $itemId, int $jobId, array $actual = []): array
    {
        $reservations = $this->open($orderId, $itemId);

        if (array_diff(array_keys($actual), array_keys($this->planned($orderId, $itemId))) !== []) {
            throw ProductionJobException::unknownMaterial($jobId);
        }

        $this->ledger->lockForChange(array_values($reservations->map(static fn (InventoryReservation $reservation): int => $reservation->id)->all()));

        foreach ($reservations as $reservation) {
            $materialId = (int) DB::table('inventory_levels')->where('id', $reservation->inventory_level_id)->value('material_id');
            $quantity = $actual[$materialId] ?? $reservation->remaining();

            if ($quantity < 0) {
                throw ProductionJobException::unknownMaterial($jobId);
            }

            if ($quantity > $reservation->remaining()) {
                try {
                    $this->ledger->resize($reservation, $reservation->quantity + $quantity - $reservation->remaining(), 'cut:grow:job:'.$jobId.':'.$reservation->id);
                } catch (InsufficientStockException) {
                    throw ProductionJobException::cutExceedsStock($this->codeOf($materialId));
                }

                $reservation->refresh();
            }

            if ($quantity > 0) {
                $this->ledger->consume($reservation, $quantity, 'issue:job:'.$jobId.':'.$reservation->id, $this->lots->assign($reservation, $quantity), MovementSource::productionJob($jobId));
                $reservation->refresh();
            }

            if ($reservation->remaining() > 0) {
                $this->ledger->release($reservation, 'cut:rest:job:'.$jobId.':'.$reservation->id, MovementSource::productionJob($jobId));
            }
        }

        return $this->mixedLots($orderId);
    }

    /**
     * Takes the stock of the standard and sample lines out when the parcel is closed: they have no production job, their
     * piece materials leave stock when they are packed (STK-25 applies to cut materials).
     */
    public function issueStockLines(int $orderId): void
    {
        $reservations = InventoryReservation::query()->where('order_id', $orderId)->whereNull('closed_at')
            ->whereIn('order_item_id', DB::table('order_items')->select('id')->where('order_id', $orderId)->whereIn('item_kind', [ProductType::Standard->value, ProductType::FabricSample->value]))
            ->orderBy('id')->get();
        $this->ledger->lockForChange(array_values($reservations->map(static fn (InventoryReservation $reservation): int => $reservation->id)->all()));

        foreach ($reservations as $reservation) {
            $this->ledger->consume($reservation, $reservation->remaining(), 'issue:order:'.$orderId.':'.$reservation->id, $this->lots->assign($reservation, $reservation->remaining()));
        }
    }

    /**
     * Puts the pieces of the standard and sample lines back when a closed parcel is cancelled before it left the shop: they were
     * not altered (SPR-23 speaks of cut material only). Each issue is reversed into its lot, once.
     */
    public function returnStockLines(int $orderId): void
    {
        $issues = DB::table('inventory_movements as mv')->join('inventory_reservations as r', 'r.id', '=', 'mv.reservation_id')->join('order_items as i', 'i.id', '=', 'r.order_item_id')
            ->where('r.order_id', $orderId)->whereIn('i.item_kind', [ProductType::Standard->value, ProductType::FabricSample->value])
            ->where('mv.reason', InventoryMovementReason::ProductionIssue->value)->where('mv.delta_on_hand', '<', 0)
            ->orderBy('mv.id')->get(['mv.id', 'mv.reservation_id']);
        // Every level of the order is locked first, in the global order; the releases of the same cancellation follow (STK-38).
        $this->ledger->lockForChange(array_values(InventoryReservation::query()->where('order_id', $orderId)->orderBy('id')->get()->map(static fn (InventoryReservation $reservation): int => $reservation->id)->all()));

        foreach ($issues as $issue) {
            $this->ledger->returnIssue((int) $issue->id, 'unpack:order:'.$orderId.':'.$issue->id, 'The packed order was cancelled before it left.');
        }
    }

    /**
     * Releases what a cancelled job still holds (URT-19, STK sınır: consumed material is never returned automatically).
     */
    public function releaseOpen(int $orderId, int $itemId, int $jobId): void
    {
        $this->ledger->releaseAll($this->open($orderId, $itemId), static fn (InventoryReservation $reservation): string => 'release:job:'.$jobId.':'.$reservation->id, MovementSource::productionJob($jobId));
    }

    /**
     * @return list<string>
     */
    private function mixedLots(int $orderId): array
    {
        return array_values(DB::table('inventory_movements as mv')->join('inventory_reservations as r', 'r.id', '=', 'mv.reservation_id')->join('materials as m', 'm.id', '=', 'mv.material_id')
            ->where('r.order_id', $orderId)->where('mv.reason', 'production_issue')->whereNotNull('mv.material_lot_id')
            ->groupBy('m.code_key')->havingRaw('count(distinct mv.material_lot_id) > 1')->orderBy('m.code_key')->pluck('m.code_key')->map(static fn (mixed $code): string => (string) $code)->all());
    }

    /**
     * @return Collection<int, InventoryReservation>
     */
    private function open(int $orderId, int $itemId): Collection
    {
        return InventoryReservation::query()->where('order_id', $orderId)->where('order_item_id', $itemId)->whereNull('closed_at')->orderBy('id')->get();
    }

    private function codeOf(int $materialId): string
    {
        return (string) DB::table('materials')->where('id', $materialId)->value('code_key');
    }
}
