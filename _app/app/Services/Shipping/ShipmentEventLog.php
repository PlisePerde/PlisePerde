<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The tracking history of a parcel (Q-03): what the carrier reported, what a poll found and what staff recorded, oldest first.
 * Reading never changes a shipment; the shipment row keeps only the last event that decides what is applied (KRG-32).
 */
final class ShipmentEventLog
{
    public const string CARRIER_WEBHOOK = 'carrier_webhook';

    public const string CARRIER_POLL = 'carrier_poll';

    public const string STAFF = 'staff';

    /**
     * Writes one event. A carrier event key that is already stored for the shipment is left alone (a webhook retry).
     */
    public function record(int $shipmentId, string $source, ?string $statusKey, CarbonInterface $occurredAt, ?string $eventKey = null, ?int $actorId = null): void
    {
        DB::table('shipment_events')->insertOrIgnore([
            'shipment_id' => $shipmentId,
            // An event that did not come from a carrier has no key of its own; each one is its own event.
            'event_key' => $eventKey ?? $source.':'.Str::ulid(),
            'status_key' => $statusKey,
            'source' => $source,
            'occurred_at' => $occurredAt->clone()->utc()->toDateTimeString(),
            'actor_user_id' => $actorId,
            'created_at' => now(),
        ]);
    }

    /**
     * @return list<\stdClass> rows with occurred_at, status_key, source and actor_name
     */
    public function for(int $shipmentId, int $limit = 100): array
    {
        return array_values(DB::table('shipment_events as e')->leftJoin('users as u', 'u.id', '=', 'e.actor_user_id')->where('e.shipment_id', $shipmentId)
            ->orderBy('e.occurred_at')->orderBy('e.id')->limit($limit)->get(['e.occurred_at', 'e.status_key', 'e.source', 'u.name as actor_name'])->all());
    }
}
