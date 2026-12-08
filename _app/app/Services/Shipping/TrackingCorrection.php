<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Enums\ShipmentStatus;
use App\Mail\OrderUpdateMail;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\OrderMailDelivery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Corrects a tracking number that staff typed wrong. Only a carrier without an API takes a typed number, so only its numbers
 * can be corrected; the old value stays in the audit log (docs/06-panels/blueprints/admin-shipment.md, Q-04).
 */
final readonly class TrackingCorrection
{
    public function __construct(private ManualDelivery $manual, private AuditLogger $audit, private OrderMailDelivery $mails) {}

    public function isPossible(Shipment $shipment): bool
    {
        return $shipment->status !== ShipmentStatus::Cancelled->value && (string) $shipment->getAttribute('tracking_number') !== '' && $this->manual->allowsCarrier($shipment);
    }

    /**
     * @return array{changed: bool, told: bool|null} `told` is null when no message was asked for
     */
    public function correct(Shipment $shipment, string $number, string $reason, bool $tellCustomer, User $actor): array
    {
        $changed = DB::transaction(function () use ($shipment, $number, $reason, $actor): bool {
            $row = DB::table('shipments')->where('id', $shipment->id)->lockForUpdate()->first(['tracking_number', 'status']);

            if ($row === null || $row->status === ShipmentStatus::Cancelled->value || (string) $row->tracking_number === $number) {
                return false;
            }

            DB::table('shipments')->where('id', $shipment->id)->update(['tracking_number' => $number, 'updated_at' => now()]);
            $this->audit->record('shipping', 'tracking_corrected', 'Tracking number corrected', ['shipment' => $shipment->public_id, 'old' => (string) $row->tracking_number, 'new' => $number, 'reason' => $reason], $shipment, $actor);

            return true;
        });

        if (! $changed || ! $tellCustomer) {
            return ['changed' => $changed, 'told' => null];
        }

        try {
            $order = Order::query()->findOrFail((int) $shipment->getAttribute('order_id'));
            $this->mails->once('tracking-correction:'.Str::ulid(), $order, new OrderUpdateMail($order, ShipmentStatus::HandedOver->value, ['tracking' => $number]));

            return ['changed' => true, 'told' => true];
        } catch (Throwable $exception) {
            // The number is already corrected; a mail failure is reported and said, never allowed to undo it.
            report($exception);

            return ['changed' => true, 'told' => false];
        }
    }
}
