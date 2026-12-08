<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Enums\ShipmentStatus;
use App\Exceptions\Orders\DeliveryAddressException;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Corrects the delivery address before the parcel leaves (delivery policy §3): a new shipping record is appended with the reason,
 * the order's own address copy stays as sold (SPR-10). No correction once a shipment exists that was not cancelled. The country
 * never changes (price and tax follow it); with a service line the province and district stay too, because the team's visit was
 * accepted for them (HZM-02).
 */
final readonly class DeliveryAddressCorrection
{
    private const array REQUIRED = ['province_name', 'district_name', 'address_line1'];

    private const array OPEN_STATUSES = [OrderStatus::PendingPayment, OrderStatus::Placed, OrderStatus::InProduction, OrderStatus::QualityCheck, OrderStatus::Packed];

    public function __construct(private DeliveryAddress $addresses, private AuditLogger $audit) {}

    public function isOpen(Order $order): bool
    {
        return in_array($order->status, self::OPEN_STATUSES, true) && $this->addresses->of($order->id) instanceof \stdClass
            && ! DB::table('shipments')->where('order_id', $order->id)->where('status', '<>', ShipmentStatus::Cancelled->value)->exists();
    }

    public function keepsArea(int $orderId): bool
    {
        return DB::table('order_items')->where('order_id', $orderId)->where('item_kind', ProductType::Service->value)->exists();
    }

    /**
     * @param  array<string, mixed>  $fields  values of DeliveryAddress::FIELDS
     *
     * @throws DeliveryAddressException
     */
    public function correct(Order $order, array $fields, string $reason, User $actor): void
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw DeliveryAddressException::reasonRequired();
        }

        DB::transaction(function () use ($order, $fields, $reason, $actor): void {
            // The order row is the lock shipments are created under, so a parcel cannot appear between the check and the write.
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $this->isOpen($locked)) {
                throw DeliveryAddressException::closed();
            }

            $current = $this->addresses->of($locked->id) ?? throw DeliveryAddressException::closed();
            $next = [];

            foreach (DeliveryAddress::FIELDS as $field) {
                $value = array_key_exists($field, $fields) ? trim((string) $fields[$field]) : (string) $current->{$field};
                $next[$field] = $value === '' ? null : $value;
            }

            if (array_any(self::REQUIRED, static fn (string $field): bool => $next[$field] === null) || ($next['company_name'] === null && ($next['first_name'] === null || $next['last_name'] === null))) {
                throw DeliveryAddressException::incomplete();
            }

            if ($this->keepsArea($locked->id) && ($next['province_name'] !== $current->province_name || $next['district_name'] !== $current->district_name)) {
                throw DeliveryAddressException::serviceArea();
            }

            $changed = array_values(array_filter(DeliveryAddress::FIELDS, static fn (string $field): bool => (string) $next[$field] !== (string) $current->{$field}));

            if ($changed === []) {
                throw DeliveryAddressException::unchanged();
            }

            $sequence = 1 + (int) DB::table('order_delivery_address_revisions')->where('order_id', $locked->id)->max('sequence');
            DB::table('order_delivery_address_revisions')->insert($next + ['order_id' => $locked->id, 'sequence' => $sequence, 'reason' => mb_substr($reason, 0, 500), 'created_by_user_id' => $actor->id, 'created_at' => now()]);
            // Field names only: the audit log must not become a second copy of the address.
            $this->audit->record('orders', 'delivery_address_corrected', 'Delivery address corrected before shipping', ['order' => $locked->public_id, 'revision' => $sequence, 'fields' => $changed], $locked, $actor);
        });
    }
}
