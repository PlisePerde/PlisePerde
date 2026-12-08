<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Data\Returns\ReturnableLine;
use App\Enums\ProductType;
use App\Enums\ReturnStatus;
use App\Enums\ShipmentStatus;
use App\Models\Order;
use App\Services\Services\DisputedInstallation;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The goods lines of an order as a return sees them, one rule for every entrance (the account page, the order page and the
 * action itself): delivered pieces less the pieces other requests hold (IAD-15, IAD-19). Service lines are not goods; their
 * money is decided by staff (IAD-41).
 */
final readonly class ReturnEligibility
{
    public function __construct(private DisputedInstallation $disputes) {}

    /**
     * @return array<int, ReturnableLine> order_item_id => line, in line order
     */
    public function lines(Order $order): array
    {
        $items = DB::table('order_items as i')->leftJoin('products as p', 'p.id', '=', 'i.product_id')->where('i.order_id', $order->id)
            ->where('i.item_kind', '!=', ProductType::Service->value)->orderBy('i.line_no')
            ->get(['i.id', 'i.line_no', 'i.product_title_snapshot', 'i.item_kind', 'i.is_withdrawal_exempt', 'i.quantity', 'i.width_mm', 'i.height_mm', 'p.tolerance_mm']);
        $delivered = $this->deliveredQuantities($order->id);
        $lines = [];

        foreach ($items as $item) {
            $lines[(int) $item->id] = $this->line($item, $delivered === null ? (int) $item->quantity : min((int) $item->quantity, $delivered[(int) $item->id] ?? 0));
        }

        return $lines;
    }

    /**
     * Pieces that reached the customer per line from the delivered parcels, or null when the whole order counts as delivered:
     * an installation confirmed by the team, or a delivery recorded without any parcel (hand delivery).
     *
     * @return array<int, int>|null
     */
    private function deliveredQuantities(int $orderId): ?array
    {
        // A refused installation (HZM-41) is no delivery, yet every piece the customer refused can be sent back.
        if ($this->disputes->exists($orderId) || DB::table('delivery_confirmations')->where('order_id', $orderId)->exists() || ! DB::table('shipments')->where('order_id', $orderId)->where('status', '!=', ShipmentStatus::Cancelled->value)->exists()) {
            return null;
        }

        return DB::table('shipment_items as si')->join('shipments as s', 's.id', '=', 'si.shipment_id')
            ->where('s.order_id', $orderId)->where('s.status', ShipmentStatus::Delivered->value)
            ->groupBy('si.order_item_id')->selectRaw('si.order_item_id as item_id, sum(si.quantity) as pieces')->get()
            ->mapWithKeys(static fn (stdClass $row): array => [(int) $row->item_id => (int) $row->pieces])->all();
    }

    private function line(stdClass $item, int $delivered): ReturnableLine
    {
        $held = DB::table('return_items as ri')->join('returns as r', 'r.id', '=', 'ri.return_id')->where('ri.order_item_id', $item->id)
            ->whereNotIn('r.status', [ReturnStatus::Rejected->value, ReturnStatus::CancelledByCustomer->value])
            // A request closed without a refund or an exchange (refused, withdrawn, or settled with the goods sent back) holds nothing.
            ->where(static fn (Builder $query): Builder => $query->where('r.status', '!=', ReturnStatus::Closed->value)->orWhereNotNull('r.exchange_order_id')
                ->orWhereExists(static fn (Builder $refund): Builder => $refund->from('refunds')->whereColumn('refunds.return_id', 'r.id')));
        $open = (clone $held)->whereNotIn('r.status', [ReturnStatus::Refunded->value, ReturnStatus::Exchanged->value, ReturnStatus::Closed->value])->exists();

        return new ReturnableLine(
            (int) $item->id, (int) $item->line_no, (string) $item->product_title_snapshot, (int) $item->quantity,
            max(0, $delivered - (int) $held->sum('ri.quantity')),
            ReturnableLine::isMadeToMeasure((string) $item->item_kind), (bool) $item->is_withdrawal_exempt, $open,
            $item->width_mm === null ? null : (int) $item->width_mm, $item->height_mm === null ? null : (int) $item->height_mm,
            $item->tolerance_mm === null ? null : (int) $item->tolerance_mm,
        );
    }
}
