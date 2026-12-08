<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Data\Legal\LegalOrderFacts;
use App\Enums\OrderAddressKind;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Reads the legal facts of an order from its stored rows.
 */
final class StoredOrderFacts
{
    public function read(Order $order): LegalOrderFacts
    {
        $row = DB::table('orders')->where('id', $order->id)->first(['cash_on_delivery_fee_minor', 'promised_delivery_date', 'tax_mode']);
        $addresses = DB::table('order_addresses')->where('order_id', $order->id)->get()->keyBy('kind');
        $shippingTaxes = DB::table('order_shipping_tax_lines')->where('order_id', $order->id)->orderBy('id')->get(['rate_numerator', 'rate_denominator', 'tax_minor']);

        return new LegalOrderFacts(
            locale: $order->locale,
            orderNumber: $order->order_number,
            placedAt: $order->created_at ?? now(),
            currencyCode: $order->currency_code,
            currencyExponent: $order->currency_exponent,
            contact: DB::table('order_contacts')->where('order_id', $order->id)->first(),
            shipping: $addresses->get(OrderAddressKind::Shipping->value),
            billing: $addresses->get(OrderAddressKind::Billing->value),
            lines: DB::table('order_items')->where('order_id', $order->id)->orderBy('line_no')->get(),
            taxLines: DB::table('order_item_tax_lines')->where('order_id', $order->id)->orderBy('id')->get()->concat($shippingTaxes),
            subtotalMinor: $order->subtotal_minor,
            shippingNetMinor: $order->shipping_net_minor,
            shippingTaxMinor: (int) $shippingTaxes->sum('tax_minor'),
            codFeeMinor: (int) ($row->cash_on_delivery_fee_minor ?? 0),
            discountMinor: $order->discount_minor,
            totalMinor: $order->total_minor,
            paymentMethod: $order->payment_method,
            promisedDeliveryDate: isset($row->promised_delivery_date) ? (string) $row->promised_delivery_date : null,
            taxMode: (string) ($row->tax_mode ?? ''),
        );
    }
}
