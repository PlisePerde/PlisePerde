<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Enums\OrderStatus;
use App\Exceptions\Production\ProductionJobException;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\ShopClock;
use App\Services\Outbox\Outbox;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The only way the promised delivery date of an order changes after it was sold (URT-29, SPR-32): staff give the new day and
 * the reason, the old day goes to `order_delivery_date_changes`, the change is audited, and the customer is told only when
 * staff choose to (DeliveryDateChangedHandler).
 */
final readonly class PromisedDateRevision
{
    public const string TOPIC = 'order.delivery_date_changed';

    public function __construct(private Outbox $outbox, private ShopClock $clock, private AuditLogger $audit) {}

    /**
     * @throws ProductionJobException without a reason, for a past or unchanged day or for an order no longer open
     */
    public function change(int $orderId, CarbonImmutable $newDate, string $reason, bool $notifyCustomer, ?int $actorId): void
    {
        if (trim($reason) === '') {
            throw ProductionJobException::reasonRequired();
        }

        DB::transaction(function () use ($orderId, $newDate, $reason, $notifyCustomer, $actorId): void {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $previous = $order->getAttribute('promised_delivery_date');
            $previous = $previous === null ? null : CarbonImmutable::parse((string) $previous)->toDateString();

            if (! $this->isOpen($order->status) || $newDate->toDateString() < $this->clock->today() || $previous === $newDate->toDateString()) {
                throw ProductionJobException::deliveryDateRefused();
            }

            DB::table('orders')->where('id', $order->id)->update(['promised_delivery_date' => $newDate->toDateString(), 'updated_at' => now()]);
            $changeId = DB::table('order_delivery_date_changes')->insertGetId([
                'order_id' => $order->id, 'previous_date' => $previous, 'new_date' => $newDate->toDateString(), 'note' => mb_substr(trim($reason), 0, 500),
                'notify_customer' => $notifyCustomer, 'changed_by_user_id' => $actorId, 'created_at' => now(),
            ]);
            $this->audit->record('orders', 'delivery_rescheduled', 'Promised delivery date changed', ['order' => $order->public_id, 'from' => $previous, 'to' => $newDate->toDateString(), 'notify_customer' => $notifyCustomer], $order, $actorId === null ? null : User::query()->find($actorId));

            if ($notifyCustomer) {
                $this->outbox->publish(self::TOPIC, 'order:'.$order->public_id.':delivery_date:'.$changeId, ['v' => 1, 'order_public_id' => $order->public_id, 'change_id' => $changeId]);
            }
        });
    }

    public function isOpen(OrderStatus $status): bool
    {
        return in_array($status, [OrderStatus::Placed, OrderStatus::InProduction, OrderStatus::QualityCheck, OrderStatus::Packed, OrderStatus::Shipped], true);
    }

    /**
     * @return list<array{previous: string|null, new: string, reason: string, notified: bool, at: string}> newest first
     */
    public function history(int $orderId): array
    {
        return array_values(DB::table('order_delivery_date_changes')->where('order_id', $orderId)->orderByDesc('id')->get()
            ->map(static fn (object $row): array => ['previous' => $row->previous_date === null ? null : (string) $row->previous_date, 'new' => (string) $row->new_date, 'reason' => (string) $row->note, 'notified' => (bool) $row->notify_customer, 'at' => (string) $row->created_at])->all());
    }
}
