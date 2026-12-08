<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Contracts\ShippingProvider;
use App\Data\Shipping\TrackingNotification;
use App\Services\Webhooks\WebhookInbox;
use Illuminate\Support\Facades\DB;

/**
 * Receives carrier tracking notifications (KRG-29): the driver verifies the signature on the raw body, then the event
 * is stored in the webhook inbox (Q-24) before the answer and applied once through ShipmentService::applyTracking, the same
 * path the poller uses. A repeated event is acknowledged without changing anything. An event for an unknown shipment or with
 * an unknown status code is accepted and ignored, so the carrier stops retrying without anything changing. A handling that fails is thrown on
 * (the carrier then redelivers it and the failed event is claimed again).
 */
final readonly class TrackingWebhookInbox
{
    public function __construct(private ShipmentService $shipments, private WebhookInbox $inbox) {}

    /**
     * @return bool false when the signature is invalid or the body unreadable; nothing was applied
     */
    public function receive(ShippingProvider $carrier, string $rawBody, string $signature): bool
    {
        $event = $carrier->parseTrackingNotification($rawBody, $signature);

        if (! $event instanceof TrackingNotification) {
            return false;
        }

        $id = $this->inbox->store('carrier_'.$carrier->code(), 'tracking', $event->eventKey, 'tracking.updated', $event->trackingNumber, [
            'tracking_number' => $event->trackingNumber, 'status' => $event->status, 'occurred_at' => $event->occurredAt->toIso8601String(),
        ], $event->occurredAt);

        if ($id === null) {
            return true;
        }

        $publicId = DB::table('shipments')->where('carrier_code', $carrier->code())->where('tracking_number', $event->trackingNumber)->value('public_id');

        if (! is_string($publicId) || $event->status === null) {
            $this->inbox->markIgnored($id);

            return true;
        }

        // A failure marks the event failed and is thrown on: the carrier gets a 5xx, sends the event again, and the inbox hands the failed row out for another try.
        $this->inbox->guard($id, fn () => $this->shipments->applyTracking($publicId, $event->status, $event));
        $this->inbox->markProcessed($id);

        return true;
    }
}
