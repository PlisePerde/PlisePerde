<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\ShipmentStatus;
use App\Models\User;
use App\Services\Notifications\StaffAlerts;
use App\Settings\ShippingSettings;
use Illuminate\Support\Facades\DB;

/**
 * A parcel still without a final status after `shipping.tracking_max_days` is no longer asked about (KRG-29); staff are
 * told once so a person follows it up (shipping.md, edge cases).
 */
final readonly class StaleShipmentAlert
{
    private const array UNRESOLVED = [ShipmentStatus::HandedOver, ShipmentStatus::InTransit, ShipmentStatus::OutForDelivery, ShipmentStatus::DeliveryFailed];

    public function __construct(private ShippingSettings $settings, private StaffAlerts $alerts) {}

    /**
     * @return int shipments reported in this run
     */
    public function run(): int
    {
        $ids = DB::table('shipments')->whereIn('status', array_column(self::UNRESOLVED, 'value'))->where('created_at', '<', now()->subDays($this->settings->tracking_max_days))->whereNull('stale_alerted_at')->pluck('id')->all();

        if ($ids === []) {
            return 0;
        }

        DB::table('shipments')->whereIn('id', $ids)->update(['stale_alerted_at' => now()]);
        $this->alerts->send(
            new StaffNotice((string) __('admin_operations.shipment.stale', ['count' => count($ids), 'days' => $this->settings->tracking_max_days], config()->string('app.locale')), StaffNoticeLevel::Warning),
            static fn (User $user): bool => $user->can('change_order_status') && $user->can('ViewAny:Shipment'),
        );

        return count($ids);
    }
}
