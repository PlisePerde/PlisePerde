<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Services\Inventory\MaterialQuantity;
use App\Services\Localization\ShopClock;
use Illuminate\Support\Facades\DB;

/**
 * The goods receipts of a purchase order, oldest first: when and by whom, the delivery note, the received quantities and
 * whether the receipt was reversed. No price is read.
 */
final readonly class PurchaseReceiptRows
{
    public function __construct(private ShopClock $clock) {}

    /**
     * @return list<array{received_at: string, received_by: string, delivery_note: string, reversal: string, lines: list<string>, note: string}>
     */
    public function of(int $purchaseOrderId): array
    {
        $receipts = DB::table('goods_receipts as r')->leftJoin('users as u', 'u.id', '=', 'r.received_by_user_id')->where(static fn ($head) => $head->where('r.purchase_order_id', $purchaseOrderId)->orWhereIn('r.id', DB::table('goods_receipt_items')->where('purchase_order_id', $purchaseOrderId)->select('goods_receipt_id')))->orderBy('r.id')
            ->get(['r.id', 'r.received_at', 'r.delivery_note_number', 'r.note', 'r.reversed_at', 'r.reversal_reason', 'u.name']);
        $lines = DB::table('goods_receipt_items as g')->join('materials as m', 'm.id', '=', 'g.material_id')->whereIn('g.goods_receipt_id', $receipts->pluck('id')->all())->orderBy('g.id')
            ->get(['g.goods_receipt_id', 'g.quantity', 'm.code_key', 'm.unit'])->groupBy('goods_receipt_id');

        return array_values($receipts->map(fn (object $receipt): array => [
            'received_at' => $this->clock->panelDateTime($receipt->received_at.' UTC'),
            'received_by' => (string) ($receipt->name ?? '—'),
            'delivery_note' => (string) ($receipt->delivery_note_number ?? '—'),
            'reversal' => $receipt->reversed_at === null ? '—' : $this->clock->panelDateTime($receipt->reversed_at.' UTC').' · '.$receipt->reversal_reason,
            'lines' => array_values(array_map(static fn (object $line): string => $line->code_key.' · '.MaterialQuantity::format((int) $line->quantity, (string) $line->unit), ($lines->get($receipt->id)?->all()) ?? [])),
            'note' => (string) ($receipt->note ?? '—'),
        ])->all());
    }
}
