<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\InventoryMovementReason;
use App\Enums\OrderStatus;
use App\Exceptions\Payments\PaymentNotAllowedException;
use App\Models\Material;
use App\Models\Order;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\InventoryLedger;
use App\Services\Orders\OrderStatusTransitionService;
use App\Services\Privacy\SubjectKey;
use App\Settings\PaymentSettings;
use Illuminate\Support\Facades\DB;

/**
 * Refusal marks of cash on delivery (ODM-39): a refused delivery is recorded once per order against the customer's account and
 * a keyed hash of the e-mail (never the address itself). Once the count reaches `payments.cash_on_delivery_block_after_refusals`
 * the method is no longer offered to that customer; the value 0 switches the block off.
 *
 * The refusal also closes the order (ODM-39): nothing was collected, so there is no money to return; the order is cancelled with
 * `cod_refused`, open reservations are released, and stock rises only when the parcel is confirmed back at the shop (ODM-47).
 */
final readonly class CashOnDeliveryRefusals
{
    private const string PROVIDER = 'cash_on_delivery';

    public function __construct(private PaymentSettings $settings, private AuditLogger $audit, private OrderStatusTransitionService $transitions, private InventoryLedger $ledger) {}

    /**
     * @return bool false when the order already carries the mark
     */
    public function record(Order $order, int $actorId, string $note): bool
    {
        return DB::transaction(function () use ($order, $actorId, $note): bool {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->payment_method->value !== self::PROVIDER) {
                throw PaymentNotAllowedException::notCashOnDelivery();
            }

            if (DB::table('cash_on_delivery_refusals')->where('order_id', $locked->id)->exists()) {
                return false;
            }

            if ($this->collected($locked->id)) {
                throw PaymentNotAllowedException::alreadyCollected();
            }

            if ($locked->status !== OrderStatus::Shipped) {
                throw PaymentNotAllowedException::notShipped();
            }

            $email = DB::table('order_contacts')->where('order_id', $locked->id)->value('email');
            DB::table('cash_on_delivery_refusals')->insert([
                'order_id' => $locked->id,
                'user_id' => $locked->user_id,
                'subject_key' => is_string($email) ? SubjectKey::current($email) : SubjectKey::current('order:'.$locked->public_id),
                'recorded_by_user_id' => $actorId,
                'note' => $note,
                'created_at' => now(),
            ]);
            $this->close($locked, $actorId, $note);
            $this->audit->record('order', 'cod_refused', 'Cash on delivery refusal recorded', ['order' => $locked->public_id], $locked);

            return true;
        });
    }

    /**
     * The refused parcel is back: standard goods return to stock as their own movement, once. Made-to-measure goods are cut to size and
     * never re-enter stock.
     *
     * @return bool false when the stock was already returned
     */
    public function returnStock(Order $order, int $actorId): bool
    {
        return DB::transaction(function () use ($order, $actorId): bool {
            $refusal = DB::table('cash_on_delivery_refusals')->where('order_id', $order->id)->lockForUpdate()->first();

            if ($refusal === null) {
                throw PaymentNotAllowedException::noRefusal();
            }

            if ($refusal->stock_returned_at !== null) {
                return false;
            }

            $items = DB::table('order_items as oi')->join('product_variants as v', 'v.id', '=', 'oi.variant_id')
                ->where('oi.order_id', $order->id)->where('oi.item_kind', '!=', 'made_to_measure')->whereNotNull('v.material_id')
                ->get(['oi.id', 'oi.quantity', 'v.material_id']);

            foreach ($items as $item) {
                $this->ledger->receive(Material::query()->findOrFail((int) $item->material_id), (int) $item->quantity, InventoryMovementReason::ReturnRestock, 'restock:cod_refusal:'.$item->id, null, $actorId, originOrderItemId: (int) $item->id);
            }

            DB::table('cash_on_delivery_refusals')->where('id', $refusal->id)->update(['stock_returned_at' => now(), 'stock_returned_by_user_id' => $actorId]);
            $this->audit->record('order', 'cod_stock_returned', 'Refused cash on delivery parcel returned to stock', ['order' => $order->public_id, 'lines' => $items->count()], $order);

            return true;
        });
    }

    public function isStockReturned(int $orderId): bool
    {
        return DB::table('cash_on_delivery_refusals')->where('order_id', $orderId)->whereNotNull('stock_returned_at')->exists();
    }

    private function close(Order $order, int $actorId, string $note): void
    {
        $this->transitions->transition($order, OrderStatus::Cancelled, OrderStatusTransitionService::REASON_COD_REFUSED, 'admin', $actorId, $note);

        DB::table('payment_attempts')->where('order_id', $order->id)->where('provider', self::PROVIDER)->whereIn('status', ['pending', 'requires_action'])->update(['status' => 'cancelled', 'updated_at' => now()]);
    }

    public function blocks(?int $userId, ?string $email): bool
    {
        $limit = $this->settings->cash_on_delivery_block_after_refusals;

        if ($limit <= 0 || ($userId === null && ($email === null || trim($email) === ''))) {
            return false;
        }

        $count = DB::table('cash_on_delivery_refusals')->where(function ($query) use ($userId, $email): void {
            if ($userId !== null) {
                $query->orWhere('user_id', $userId);
            }

            if ($email !== null && trim($email) !== '') {
                $query->orWhereIn('subject_key', SubjectKey::matching($email));
            }
        })->count();

        return $count >= $limit;
    }

    private function collected(int $orderId): bool
    {
        return DB::table('payment_attempts')->where('order_id', $orderId)->where('provider', self::PROVIDER)->where('status', 'succeeded')->exists();
    }
}
