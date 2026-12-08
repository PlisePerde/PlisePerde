<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Contracts\ShippingProvider;
use App\Enums\ShipmentStatus;
use App\Services\Operations\Health\HourlySignals;
use App\Settings\ShippingSettings;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Asks carriers without webhooks for the status of open shipments, up to `shipping.tracking_max_days` after creation (KRG-29).
 * A carrier whose record names another tracking method (webhook or none) is never asked.
 */
final readonly class TrackingPoller
{
    private const string POLL = 'poll';

    public function __construct(private ShipmentService $shipments, private ShippingSettings $settings, private HourlySignals $signals) {}

    /**
     * @param  array<string, ShippingProvider>  $carriers  keyed by carrier code
     * @return int shipments whose status was read
     */
    public function poll(array $carriers): int
    {
        $polled = 0;
        $since = now()->subDays($this->settings->tracking_max_days);
        $carriers = array_diff_key($carriers, DB::table('shipping_carriers')->where('tracking_method', '!=', self::POLL)->pluck('code_key', 'code_key')->all());

        foreach (DB::table('shipments')->whereIn('status', [ShipmentStatus::HandedOver->value, ShipmentStatus::InTransit->value, ShipmentStatus::OutForDelivery->value, ShipmentStatus::DeliveryFailed->value])->whereNotNull('tracking_number')->where('created_at', '>=', $since)->orderBy('id')->get() as $shipment) {
            $carrier = $carriers[(string) $shipment->carrier_code] ?? null;

            if ($carrier === null) {
                continue;
            }

            try {
                $this->shipments->applyTracking((string) $shipment->public_id, $carrier->trackingStatus((string) $shipment->tracking_number));
            } catch (Throwable $error) {
                // One carrier error must not end the round for every other shipment.
                report($error);
                $this->signals->add(HourlySignals::CARRIER_ERRORS);

                continue;
            }

            $polled++;
        }

        return $polled;
    }
}
