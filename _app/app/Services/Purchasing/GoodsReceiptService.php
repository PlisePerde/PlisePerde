<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Data\Inventory\MovementSource;
use App\Data\Purchasing\ReceiptDetails;
use App\Enums\InventoryMovementReason;
use App\Enums\PurchaseOrderStatus;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Exceptions\Purchasing\PurchasingException;
use App\Models\Material;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\InventoryLedger;
use App\Settings\PurchasingSettings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

/**
 * Receiving goods: one transaction writes the receipt, opens the lot (or adds to its received total), adds stock and the
 * lot balance through the ledger and
 * moves the purchase order forward. The same receipt key never receives twice (SIP-05, ROL permissions
 * approve_over_receipt and receive_without_po are checked by the caller and passed as flags).
 */
final readonly class GoodsReceiptService
{
    public function __construct(private InventoryLedger $ledger, private PurchasingSettings $settings, private MaterialCosting $costing, private BackorderAllocator $backorders, private AuditLogger $audit) {}

    /**
     * @param  list<array{material_id: int, quantity: int, purchase_order_item_id?: int|null, lot_code?: string|null}>  $lines
     * @return string public id of the receipt (the existing one for a repeated key)
     */
    public function receive(int $supplierId, string $receiptKey, array $lines, bool $allowOverReceipt = false, bool $allowWithoutOrder = false, ?int $actorId = null, ?ReceiptDetails $details = null): string
    {
        $details ??= new ReceiptDetails;

        try {
            return $this->store($supplierId, $receiptKey, $lines, $allowOverReceipt, $allowWithoutOrder, $actorId, $details);
        } catch (UniqueConstraintViolationException $exception) {
            // A concurrent retry stored the same receipt key between our check and our insert: answer like the repeated key it is.
            $existing = DB::table('goods_receipts')->where('receipt_key', $receiptKey)->first();

            if ($existing === null) {
                throw $exception;
            }

            $this->assertSameReceipt($existing, $supplierId, $lines, $receiptKey);

            return (string) $existing->public_id;
        }
    }

    /**
     * @param  list<array{material_id: int, quantity: int, purchase_order_item_id?: int|null, lot_code?: string|null}>  $lines
     */
    private function store(int $supplierId, string $receiptKey, array $lines, bool $allowOverReceipt, bool $allowWithoutOrder, ?int $actorId, ReceiptDetails $details): string
    {
        return DB::transaction(function () use ($supplierId, $receiptKey, $lines, $allowOverReceipt, $allowWithoutOrder, $actorId, $details): string {
            $existing = DB::table('goods_receipts')->where('receipt_key', $receiptKey)->first();

            if ($existing !== null) {
                $this->assertSameReceipt($existing, $supplierId, $lines, $receiptKey);

                return (string) $existing->public_id;
            }

            foreach ($lines as $line) {
                if ($line['quantity'] < 1) {
                    throw PurchasingException::receiptQuantityInvalid($line['material_id']);
                }
            }

            $publicId = Str::upper((string) Str::ulid());
            // The order lines are locked before any level, and the levels of every received material in ascending id (STK-38).
            $orderLines = array_values(array_filter(array_map(static fn (array $line): ?int => $line['purchase_order_item_id'] ?? null, $lines)));
            DB::table('purchase_orders')->whereIn('id', DB::table('purchase_order_items')->whereIn('id', $orderLines)->select('purchase_order_id'))->orderBy('id')->lockForUpdate()->get(['id']);
            $this->ledger->lockForChange([], array_map(static fn (array $line): int => $line['material_id'], $lines));
            $receiptId = DB::table('goods_receipts')->insertGetId([
                'public_id' => $publicId, 'supplier_id' => $supplierId, 'receipt_key' => $receiptKey,
                'received_at' => now(), 'received_by_user_id' => $actorId, 'created_at' => now(),
                'delivery_note_number' => $details->deliveryNoteNumber, 'note' => $details->note(),
            ]);
            $touchedOrders = [];
            $rejections = $this->rejectionsByMaterial($details);
            $overReceived = false;
            $withoutOrder = false;

            foreach ($lines as $line) {
                $itemId = $line['purchase_order_item_id'] ?? null;
                $orderId = null;

                if ($itemId === null && ! $allowWithoutOrder) {
                    throw PurchasingException::receiptWithoutOrderNotAllowed();
                }

                $withoutOrder = $withoutOrder || $itemId === null;

                if ($itemId !== null) {
                    ['order_id' => $orderId, 'over' => $over] = $this->applyToOrderItem($itemId, $line['quantity'], $allowOverReceipt, $supplierId, $line['material_id']);
                    $overReceived = $overReceived || $over;
                    $touchedOrders[$orderId] = true;
                }

                // Level first, as every stock path does (STK-38), then the material: two receipts of one material blend the average
                // cost one after the other.
                $level = $this->ledger->lockLevel(Material::query()->findOrFail($line['material_id']));
                $material = Material::query()->lockForUpdate()->findOrFail($line['material_id']);
                $lotId = $this->lotFor($material, $line['lot_code'] ?? null, $line['quantity']);

                $priced = $this->priceOf($line, $itemId);
                $receiptItemId = DB::table('goods_receipt_items')->insertGetId([
                    'goods_receipt_id' => $receiptId, 'purchase_order_id' => $orderId, 'purchase_order_item_id' => $itemId,
                    'material_id' => $material->id, 'material_lot_id' => $lotId, 'quantity' => $line['quantity'],
                ] + $this->rejectionColumns($rejections, $material->code_key) + ($priced ?? []));

                if ($priced !== null) {
                    $this->costing->blend($material->id, $level->on_hand_qty, $line['quantity'], $priced['cost_numerator_minor']);
                }

                // The key is stable per receipt line: goods_receipt:{item_id} (SAT-18).
                $this->ledger->receive($material, $line['quantity'], InventoryMovementReason::GoodsReceipt, 'goods_receipt:'.$receiptItemId, $lotId, $actorId, source: MovementSource::goodsReceipt($receiptItemId));
            }

            // Receiving more than the tolerance or without an order needs a written reason (SAT-14, SAT-17); the transaction rolls back without one.
            if ($overReceived && $details->hasReason()) {
                DB::table('goods_receipts')->where('id', $receiptId)->update(['over_receipt_reason' => mb_substr((string) $details->reason, 0, 500)]);
            }

            if ($overReceived && ! $details->hasReason()) {
                throw PurchasingException::overReceiptReasonRequired();
            }

            if ($withoutOrder && ! $details->hasReason()) {
                throw PurchasingException::withoutOrderReasonRequired();
            }

            $this->audit->record('purchasing', 'goods_received', 'Goods received', [
                'receipt' => $publicId, 'delivery_note' => $details->deliveryNoteNumber, 'reason' => $details->reason, 'rejected' => $details->rejections,
                'over_receipt' => $overReceived, 'without_order' => $withoutOrder,
            ]);

            foreach (array_unique(array_column($lines, 'material_id')) as $materialId) {
                $receivedItemIds = array_values(array_filter(array_map(
                    static fn (array $line): ?int => (int) $line['material_id'] === (int) $materialId ? ($line['purchase_order_item_id'] ?? null) : null,
                    $lines,
                )));
                $this->backorders->allocate((int) $materialId, $receivedItemIds);
            }

            // A receipt of one order names it on its head; a receipt that spans several orders is found through its lines.
            if (count($touchedOrders) === 1) {
                DB::table('goods_receipts')->where('id', $receiptId)->update(['purchase_order_id' => array_key_first($touchedOrders)]);
            }

            foreach (array_keys($touchedOrders) as $orderId) {
                $this->refreshStatus($orderId);
            }

            return $publicId;
        });
    }

    /**
     * The refused quantities per material code, summed; each is written once, on the first receipt line of that material.
     *
     * @return array<string, array{quantity: int, reason: string}>
     */
    private function rejectionsByMaterial(ReceiptDetails $details): array
    {
        $byMaterial = [];

        foreach ($details->rejections as $rejection) {
            $known = $byMaterial[$rejection['material']] ?? ['quantity' => 0, 'reason' => ''];
            $byMaterial[$rejection['material']] = ['quantity' => $known['quantity'] + $rejection['quantity'], 'reason' => $known['reason'] === '' ? $rejection['reason'] : $known['reason']];
        }

        return $byMaterial;
    }

    /**
     * @param  array<string, array{quantity: int, reason: string}>  $rejections  consumed: a material's refusal goes onto one line only
     * @return array{rejected_qty: int, reject_reason: string|null}
     */
    private function rejectionColumns(array &$rejections, string $materialCode): array
    {
        $rejection = $rejections[$materialCode] ?? null;
        unset($rejections[$materialCode]);

        return $rejection === null
            ? ['rejected_qty' => 0, 'reject_reason' => null]
            : ['rejected_qty' => $rejection['quantity'], 'reject_reason' => mb_substr($rejection['reason'], 0, 200)];
    }

    /**
     * A repeated key is a retry of the same delivery note and returns the receipt already made; the same key with other lines or another
     * supplier is a different delivery and must not be swallowed silently (ADR-0120).
     *
     * @param  list<array{material_id: int, quantity: int, purchase_order_item_id?: int|null, lot_code?: string|null}>  $lines
     */
    private function assertSameReceipt(stdClass $existing, int $supplierId, array $lines, string $receiptKey): void
    {
        $key = static fn (int $materialId, ?int $itemId, int $quantity): string => $materialId.'|'.($itemId ?? '-').'|'.$quantity;
        $stored = DB::table('goods_receipt_items')->where('goods_receipt_id', $existing->id)->get(['material_id', 'purchase_order_item_id', 'quantity'])
            ->map(static fn (object $row): string => $key((int) $row->material_id, $row->purchase_order_item_id === null ? null : (int) $row->purchase_order_item_id, (int) $row->quantity))->sort()->values()->all();
        $given = collect($lines)->map(static fn (array $line): string => $key((int) $line['material_id'], isset($line['purchase_order_item_id']) ? (int) $line['purchase_order_item_id'] : null, (int) $line['quantity']))->sort()->values()->all();

        if ((int) $existing->supplier_id !== $supplierId || $stored !== $given) {
            throw PurchasingException::receiptKeyReused($receiptKey);
        }
    }

    /**
     * The price and TRY cost of a receipt line: the order line's price in the order's currency, else the price the caller gives.
     *
     * @param  array{unit_price_minor?: int, price_unit_qty?: int, currency_code?: string}  $line
     * @return array<string, mixed>|null null when nothing states a price (the average cost stays as it is)
     */
    private function priceOf(array $line, ?int $itemId): ?array
    {
        if ($itemId !== null) {
            $item = DB::table('purchase_order_items as i')->join('purchase_orders as o', 'o.id', '=', 'i.purchase_order_id')->where('i.id', $itemId)->first(['i.unit_price_minor', 'i.price_unit_qty', 'o.currency_code']);

            return $item === null ? null : $this->costing->priceLine((int) $item->unit_price_minor, (int) $item->price_unit_qty, (string) $item->currency_code);
        }

        if (isset($line['unit_price_minor'], $line['price_unit_qty'], $line['currency_code'])) {
            return $this->costing->priceLine($line['unit_price_minor'], $line['price_unit_qty'], $line['currency_code']);
        }

        return null;
    }

    /**
     * @return array{order_id: int, over: bool}
     */
    private function applyToOrderItem(int $itemId, int $quantity, bool $allowOver, int $supplierId, int $materialId): array
    {
        $item = DB::table('purchase_order_items')->where('id', $itemId)->lockForUpdate()->firstOrFail();
        $order = DB::table('purchase_orders')->where('id', $item->purchase_order_id)->lockForUpdate()->firstOrFail();

        if ((int) $item->material_id !== $materialId || (int) $order->supplier_id !== $supplierId) {
            throw PurchasingException::receiptLineMismatch($itemId);
        }

        if (! in_array($order->status, [PurchaseOrderStatus::Sent->value, PurchaseOrderStatus::PartiallyReceived->value], true)) {
            throw PurchasingException::orderNotReceivable((string) $order->status);
        }

        $limit = (int) $item->ordered_qty + intdiv((int) $item->ordered_qty * $this->settings->over_receipt_tolerance_basis_points, 10000);

        $over = (int) $item->received_qty + $quantity > $limit;

        if ($over && ! $allowOver) {
            throw PurchasingException::overReceipt($itemId);
        }

        DB::table('purchase_order_items')->where('id', $itemId)->update(['received_qty' => (int) $item->received_qty + $quantity]);

        return ['order_id' => (int) $order->id, 'over' => $over];
    }

    private function lotFor(Material $material, ?string $lotCode, int $quantity): ?int
    {
        if (! $material->has_lot_tracking) {
            return null;
        }

        if ($lotCode === null || $lotCode === '') {
            throw PurchasingException::lotRequired($material->id);
        }

        $lot = DB::table('material_lots')->where('material_id', $material->id)->where('lot_code', $lotCode)->lockForUpdate()->first();

        if ($lot !== null) {
            DB::table('material_lots')->where('id', $lot->id)->update(['received_qty' => (int) $lot->received_qty + $quantity, 'updated_at' => now()]);

            return (int) $lot->id;
        }

        return DB::table('material_lots')->insertGetId([
            'material_id' => $material->id, 'lot_code' => $lotCode, 'received_qty' => $quantity, 'on_hand_qty' => 0,
            'received_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /**
     * A lot keeps a positive received total (database check): one whose only receipt is reversed keeps the figure as history and is closed.
     */
    private function takeBackFromLot(int $lotId, int $quantity): void
    {
        $received = (int) DB::table('material_lots')->where('id', $lotId)->value('received_qty');
        DB::table('material_lots')->where('id', $lotId)->update(($received > $quantity ? ['received_qty' => $received - $quantity] : ['is_closed' => true]) + ['updated_at' => now()]);
    }

    private function refreshStatus(int $orderId): void
    {
        $open = DB::table('purchase_order_items')->where('purchase_order_id', $orderId)->whereRaw('received_qty + cancelled_qty < ordered_qty')->exists();
        $any = DB::table('purchase_order_items')->where('purchase_order_id', $orderId)->where('received_qty', '>', 0)->exists();

        DB::table('purchase_orders')->where('id', $orderId)->update(['status' => $open ? ($any ? PurchaseOrderStatus::PartiallyReceived->value : PurchaseOrderStatus::Sent->value) : PurchaseOrderStatus::Received->value, 'version' => DB::raw('version + 1'), 'updated_at' => now()]);
    }

    /**
     * A wrong receipt is never deleted or edited (SAT-21): it is reversed with an opposite movement per line, the order
     * lines get their open quantity back and the receipt keeps who reversed it and why; the correct goods are then received anew.
     *
     * @throws PurchasingException when it was reversed before or the stock is no longer free
     */
    public function reverse(string $receiptPublicId, string $reason, ?int $actorId = null): void
    {
        if (trim($reason) === '') {
            throw PurchasingException::reversalReasonRequired();
        }

        DB::transaction(function () use ($receiptPublicId, $reason, $actorId): void {
            $receipt = DB::table('goods_receipts')->where('public_id', $receiptPublicId)->lockForUpdate()->firstOrFail();

            if ($receipt->reversed_at !== null) {
                throw PurchasingException::receiptAlreadyReversed();
            }

            $items = DB::table('goods_receipt_items')->where('goods_receipt_id', $receipt->id)->orderBy('material_id')->orderBy('id')->get();
            $this->ledger->lockForChange([], array_values(array_map(intval(...), $items->pluck('material_id')->all())));
            $orders = [];

            foreach ($items as $item) {
                $movement = DB::table('inventory_movements')->where('goods_receipt_item_id', $item->id)->where('reason', InventoryMovementReason::GoodsReceipt->value)->where('delta_on_hand', '>', 0)->first();

                if ($movement === null) {
                    throw PurchasingException::receiptNotReversible();
                }

                if ($item->cost_numerator_minor !== null) {
                    $this->costing->unblend((int) $item->material_id, (int) DB::table('inventory_levels')->where('material_id', $item->material_id)->value('on_hand_qty'), (int) $item->quantity, (int) $item->cost_numerator_minor);
                }

                try {
                    $this->ledger->reverse((int) $movement->id, 'goods_receipt_reversal:'.$item->id, $actorId, mb_substr($reason, 0, 500), MovementSource::goodsReceipt((int) $item->id));
                } catch (InsufficientStockException) {
                    throw PurchasingException::receiptNotReversible();
                }

                if ($item->material_lot_id !== null) {
                    $this->takeBackFromLot((int) $item->material_lot_id, (int) $item->quantity);
                }

                if ($item->purchase_order_item_id !== null) {
                    DB::table('purchase_order_items')->where('id', $item->purchase_order_item_id)->decrement('received_qty', (int) $item->quantity);
                    $orders[(int) $item->purchase_order_id] = true;
                }
            }

            foreach (array_keys($orders) as $orderId) {
                $this->refreshStatus($orderId);
            }

            DB::table('goods_receipts')->where('id', $receipt->id)->update(['reversed_at' => now(), 'reversed_by_user_id' => $actorId, 'reversal_reason' => mb_substr($reason, 0, 500)]);
            $this->audit->record('purchasing', 'goods_receipt_reversed', 'Goods receipt reversed', ['receipt' => $receiptPublicId, 'reason' => $reason]);
        });
    }
}
