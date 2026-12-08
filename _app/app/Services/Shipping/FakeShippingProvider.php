<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Contracts\ShippingProvider;
use App\Data\Shipping\TrackingNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * In-memory carrier for local work and tests; no network (TDA-07). Its webhook is signed with HMAC-SHA256 over the raw body.
 */
final class FakeShippingProvider implements ShippingProvider
{
    /** The fake carrier reports the shared statuses under its own upper-case codes, as a real carrier would. */
    private const array STATUS_TABLE = [
        'CREATED' => 'created',
        'ACCEPTED' => 'handed_over',
        'IN_TRANSIT' => 'in_transit',
        'OUT_FOR_DELIVERY' => 'out_for_delivery',
        'DELIVERED' => 'delivered',
        'DELIVERY_FAILED' => 'delivery_failed',
        'RETURNED' => 'returned_to_sender',
        'CANCELLED' => 'cancelled',
    ];

    /** @var array<string, string> tracking number => status */
    public array $statuses = [];

    /** @var array<string, string> tracking number => label PDF bytes; empty means the carrier issues no label */
    public array $labels = [];

    public function code(): string
    {
        return 'fake';
    }

    public function createShipment(string $dispatchKey, int $weightGrams): string
    {
        $tracking = 'FK'.Str::upper(substr(hash('sha256', $dispatchKey), 0, 10));
        $this->statuses[$tracking] ??= 'created';

        return $tracking;
    }

    public function cancelShipment(string $trackingNumber): bool
    {
        if (in_array($this->statuses[$trackingNumber] ?? 'created', ['created', 'handed_over', 'cancelled'], true)) {
            $this->statuses[$trackingNumber] = 'cancelled';

            return true;
        }

        return false;
    }

    public function createReturnShipment(string $trackingNumber, string $dispatchKey): string
    {
        $return = 'FR'.Str::upper(substr(hash('sha256', $trackingNumber.$dispatchKey), 0, 10));
        $this->statuses[$return] ??= 'created';

        return $return;
    }

    public function trackingStatus(string $trackingNumber): string
    {
        return $this->statuses[$trackingNumber] ?? 'created';
    }

    public function label(string $trackingNumber): ?string
    {
        return $this->labels[$trackingNumber] ?? null;
    }

    public function sign(string $rawBody): string
    {
        return hash_hmac('sha256', $rawBody, config()->string('app.key'));
    }

    public function parseTrackingNotification(string $rawBody, string $signature): ?TrackingNotification
    {
        if (! hash_equals($this->sign($rawBody), $signature)) {
            return null;
        }

        $data = json_decode($rawBody, true);

        if (! is_array($data) || ! isset($data['event_id'], $data['tracking_number'], $data['status_code'], $data['occurred_at'])) {
            return null;
        }

        return new TrackingNotification(
            (string) $data['event_id'],
            (string) $data['tracking_number'],
            new CarrierStatusMap(self::STATUS_TABLE)->normalize((string) $data['status_code']),
            CarbonImmutable::parse((string) $data['occurred_at'])->utc(),
        );
    }
}
