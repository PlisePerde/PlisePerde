<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Models\Order;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * An order's own copy of the customer and delivery address in the shape staff orders take, so a replacement or spare-part order
 * ships and is invoiced to the same place, in the order's language, without anything typed again.
 */
final readonly class OrderCustomerData
{
    /**
     * @return array{first_name: string, last_name: string, email: ?string, phone: ?string, province: string, district: string, address: string, country_code: string, neighbourhood: ?string, address_line2: ?string, postal_code: ?string, company_name: ?string, tax_office: ?string, tax_number: ?string, locale: string}
     */
    public function of(Order $order): array
    {
        $contact = DB::table('order_contacts')->where('order_id', $order->id)->firstOrFail();
        $address = app(DeliveryAddress::class)->of($order->id) ?? throw (new ModelNotFoundException)->setModel(Order::class, [$order->id]);

        return [
            'first_name' => (string) $contact->first_name, 'last_name' => (string) $contact->last_name,
            'email' => $contact->email, 'phone' => $contact->phone,
            'province' => (string) $address->province_name, 'district' => (string) $address->district_name, 'address' => (string) $address->address_line1,
            'country_code' => (string) $address->country_code, 'neighbourhood' => $address->neighbourhood_name, 'address_line2' => $address->address_line2, 'postal_code' => $address->postal_code,
            'company_name' => $address->company_name, 'tax_office' => $address->tax_office, 'tax_number' => $address->tax_number, 'locale' => (string) $order->locale,
        ];
    }
}
