<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderAddressKind;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Where an order is delivered today: the address it was sold with (`order_addresses`, never changed, SPR-10) overlaid with the
 * newest correction record. Everything that ships, visits or shows the delivery address reads it here; contracts and invoices keep
 * reading the order's own copy.
 */
final readonly class DeliveryAddress
{
    /** The fields a correction may replace; the country, and with it price and tax, is never one of them. */
    public const array FIELDS = ['first_name', 'last_name', 'company_name', 'province_name', 'district_name', 'neighbourhood_name', 'address_line1', 'address_line2', 'postal_code', 'directions', 'phone'];

    /**
     * @return stdClass|null the columns of `order_addresses`; null for an order without a delivery address
     */
    public function of(int $orderId): ?stdClass
    {
        $address = DB::table('order_addresses')->where('order_id', $orderId)->where('kind', OrderAddressKind::Shipping->value)->first();

        if ($address === null) {
            return null;
        }

        $revision = DB::table('order_delivery_address_revisions')->where('order_id', $orderId)->orderByDesc('sequence')->first();

        if ($revision !== null) {
            foreach (self::FIELDS as $field) {
                $address->{$field} = $revision->{$field};
            }
        }

        return $address;
    }

    public function isCorrected(int $orderId): bool
    {
        return DB::table('order_delivery_address_revisions')->where('order_id', $orderId)->exists();
    }
}
