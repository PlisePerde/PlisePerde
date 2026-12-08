<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Enums\OrderAddressKind;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * A sale delivered abroad waits for the accounting staff: which document and which VAT apply there is not decided yet
 * (Q-15, commercial-info.md edge cases), so it is never sent to the integrator on its own.
 */
final readonly class InvoiceDestination
{
    public function needsApproval(Order $order): bool
    {
        // A list may have read the country with its rows.
        $country = array_key_exists('shipping_country_code', $order->getAttributes())
            ? $order->getAttribute('shipping_country_code')
            : DB::table('order_addresses')->where('order_id', $order->id)->where('kind', OrderAddressKind::Shipping->value)->value('country_code');

        return is_string($country) && $country !== config()->string('invoicing.domestic_country');
    }
}
