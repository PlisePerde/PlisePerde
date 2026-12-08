<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Enums\ReturnStatus;
use App\Exceptions\Returns\ReturnRequestException;
use App\Models\Order;
use App\Services\Orders\OrderServiceArea;
use App\Services\Services\AppointmentRequests;
use App\Services\Services\AppointmentSettings;
use Illuminate\Support\Facades\DB;

/**
 * Collecting a mounted or large item with the shop's own team instead of a parcel (IAD-48): only inside the service area, it
 * books a service visit for the order's delivery address and ties it to the return; the time is confirmed on the appointment.
 */
final readonly class ReturnPickup
{
    private const string KIND = 'service_visit';

    public function __construct(private OrderServiceArea $area, private AppointmentRequests $appointments, private AppointmentSettings $settings) {}

    public function isOpen(string $returnPublicId): bool
    {
        $return = DB::table('returns')->where('public_id', $returnPublicId)->first(['status', 'order_id', 'appointment_id']);

        return $return !== null && $return->appointment_id === null && in_array($return->status, [ReturnStatus::Approved->value, ReturnStatus::AwaitingShipment->value], true)
            && $this->settings->kindEnabled(self::KIND) && $this->area->covered((int) $return->order_id) !== null;
    }

    /**
     * @return int the appointment id
     */
    public function book(string $returnPublicId, string $preferredDate, string $preferredSlot, int $actorId): int
    {
        $return = DB::table('returns')->where('public_id', $returnPublicId)->firstOrFail();

        if (! $this->isOpen($returnPublicId)) {
            throw ReturnRequestException::notAllowed((string) $return->status, 'pickup');
        }

        $order = Order::query()->findOrFail((int) $return->order_id);
        $contact = DB::table('order_contacts')->where('order_id', $order->id)->firstOrFail();
        $place = $this->area->covered($order->id) ?? throw ReturnRequestException::notAllowed((string) $return->status, 'pickup');

        $appointment = $this->appointments->submit([
            'kind' => self::KIND, 'contact_name' => trim($contact->first_name.' '.$contact->last_name), 'contact_phone' => (string) $contact->phone, 'contact_email' => $contact->email,
            'province_id' => $place['province_id'], 'district_id' => $place['district_id'], 'address_line' => (string) $place['address']->address_line1, 'preferred_date' => $preferredDate, 'preferred_slot' => $preferredSlot,
            'party_size' => null, 'note' => (string) __('returns_admin.pickup_note', ['number' => $order->order_number], 'tr'), 'locale' => (string) $order->locale, 'user_id' => $order->user_id, 'order_id' => $order->id,
        ]);
        DB::table('returns')->where('id', $return->id)->update(['appointment_id' => $appointment->id, 'updated_at' => now()]);

        return $appointment->id;
    }
}
