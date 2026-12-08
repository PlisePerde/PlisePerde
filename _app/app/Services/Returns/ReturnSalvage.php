<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Data\Returns\ReturnableLine;
use App\Enums\InventoryMovementReason;
use App\Exceptions\Returns\ReturnRequestException;
use App\Models\Material;
use App\Services\Inventory\InventoryLedger;
use Illuminate\Support\Facades\DB;

/**
 * Parts recovered from returned made-to-measure goods (IAD-54, inventory.md): the goods themselves are never resellable, but a
 * recovered part goes back into material stock as its own salvage movement, tied to the return line so it stays traceable.
 */
final readonly class ReturnSalvage
{
    public function __construct(private InventoryLedger $ledger) {}

    /**
     * @return array<int, string> order_item_id => title of the inspected made-to-measure lines of the return
     */
    public function candidates(int $returnId): array
    {
        return DB::table('return_items as ri')->join('order_items as oi', 'oi.id', '=', 'ri.order_item_id')->where('ri.return_id', $returnId)->whereNotNull('ri.inspection_result')
            ->get(['oi.id', 'oi.product_title_snapshot', 'oi.item_kind'])->filter(static fn (object $row): bool => ReturnableLine::isMadeToMeasure((string) $row->item_kind))
            ->mapWithKeys(static fn (object $row): array => [(int) $row->id => (string) $row->product_title_snapshot])->all();
    }

    public function record(int $returnId, int $orderItemId, Material $material, int $quantity, string $note, int $actorId, string $requestKey): void
    {
        if (! array_key_exists($orderItemId, $this->candidates($returnId)) || $quantity < 1 || trim($note) === '') {
            throw ReturnRequestException::notAllowed('salvage', (string) $orderItemId);
        }

        $lineId = (int) DB::table('return_items')->where('return_id', $returnId)->where('order_item_id', $orderItemId)->value('id');
        $this->ledger->receive($material, $quantity, InventoryMovementReason::SalvageAdjustment, 'salvage:return_item:'.$lineId.':'.$requestKey, null, $actorId, trim($note), originOrderItemId: $orderItemId);
    }
}
