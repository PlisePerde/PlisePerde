<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Data\Checkout\CheckoutData;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Order;
use App\Models\Product;
use App\Services\Identity\PhoneNormalizer;
use App\Settings\ServiceSettings;

/**
 * Opens the appointment request that a bought service calls for (HZM-09): one "requested" visit per service kind on the order, with
 * the order's delivery address and contact, for the team to schedule. No customer mail goes from here: the order confirmation
 * already tells them, and the visit is booked from /randevular/ or by the team.
 */
final readonly class OrderAppointments
{
    public function __construct(private ServiceSettings $settings, private PhoneNormalizer $phones) {}

    /**
     * @param  list<int>  $serviceProductIds  products of the service lines on the order
     */
    public function openFor(Order $order, array $serviceProductIds, CheckoutData $data, ?int $provinceId, ?int $districtId): void
    {
        foreach (array_unique($serviceProductIds) as $productId) {
            $kind = match ($productId) {
                $this->settings->installation_product_id => 'installation',
                $this->settings->measurement_product_id => 'measurement',
                default => null,
            };

            if ($kind === null || ! Product::query()->whereKey($productId)->exists()) {
                continue;
            }

            (new Appointment)->forceFill(['status' => AppointmentStatus::Requested->value, 'version' => 1])->fill([
                'kind' => $kind, 'user_id' => $order->user_id, 'order_id' => $order->id, 'contact_name' => trim($data->firstName.' '.$data->lastName),
                'contact_phone' => $this->phones->toE164($data->phone ?? $data->shipping->phone ?? '') ?? $data->phone ?? '',
                'contact_email' => $data->email, 'province_id' => $provinceId, 'district_id' => $districtId,
                'address_snapshot' => ['province' => $data->shipping->provinceName, 'district' => $data->shipping->districtName, 'address_line' => $data->shipping->addressLine1, 'directions' => $data->shipping->directions],
                'locale' => $order->locale,
                // The installation visit carries the day the customer asked for at checkout (SPT-26, HZM-20).
                'preferred_date' => $kind === 'installation' ? $data->visitDate : null,
                'preferred_slot' => $kind === 'installation' ? $data->visitSlot : null,
            ])->save();
        }
    }
}
