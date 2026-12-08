<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Data\Payments\HostedCheckoutRequest;
use App\Enums\OrderAddressKind;
use App\Models\Order;
use App\Services\Orders\OrderLinks;
use App\Services\Pricing\Allocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Locale;

/**
 * Builds the provider request from the stored order only (never from the browser): contact and address copies, one line per
 * order item and one for everything else (shipping and tax rounding), so the lines always add up to the order total (a surplus of the order over its items is the extra line; a reduction that sits on the order is spread over the lines).
 */
final readonly class HostedCheckoutRequests
{
    public function __construct(private OrderLinks $links) {}

    public function forOrder(Order $order, string $buyerIp, string $callbackUrl): HostedCheckoutRequest
    {
        $contact = DB::table('order_contacts')->where('order_id', $order->id)->first();
        $address = DB::table('order_addresses')->where('order_id', $order->id)->where('kind', OrderAddressKind::Shipping->value)->first();
        $lines = [];
        $sum = 0;

        foreach (DB::table('order_items')->where('order_id', $order->id)->orderBy('line_no')->get(['id', 'product_title_snapshot', 'quantity', 'total_minor']) as $item) {
            $lines[] = ['id' => 'L'.$item->id, 'name' => mb_substr((string) $item->product_title_snapshot, 0, 120), 'amount_minor' => (int) $item->total_minor, 'quantity' => max(1, (int) $item->quantity)];
            $sum += (int) $item->total_minor;
        }

        if ($order->total_minor > $sum) {
            $lines[] = ['id' => 'EXTRA', 'name' => (string) __('hosted_checkout.extra_line', [], $order->locale), 'amount_minor' => $order->total_minor - $sum, 'quantity' => 1];
        } elseif ($order->total_minor < $sum && $sum > 0) {
            // A reduction that sits on the order and not on its lines: the lines are scaled down to the amount that is charged, because the providers reject a basket that adds up to more.
            $scaled = Allocation::byRatios($order->total_minor, array_column($lines, 'amount_minor'));

            foreach ($lines as $index => $line) {
                $lines[$index]['amount_minor'] = $scaled[$index];
            }
        }

        $page = $this->links->signedPage($order, 'order.thanks');
        $first = (string) ($contact->first_name ?? __('hosted_checkout.guest_first_name', [], $order->locale));
        $last = (string) ($contact->last_name ?? __('hosted_checkout.guest_last_name', [], $order->locale));
        $email = (string) ($contact->email ?? '');

        return new HostedCheckoutRequest(
            conversationKey: 'pending',
            amountMinor: $order->total_minor,
            currencyCode: $order->currency_code,
            // A phone-only order still needs an address the provider can write to: the shop's own sender, never an invented one.
            buyerEmail: $email === '' ? config()->string('mail.from.address') : Str::ascii($email),
            buyerName: $first,
            buyerSurname: $last,
            buyerPhone: (string) ($contact->phone ?? ($address->phone ?? '')),
            buyerIp: $buyerIp,
            address: $address === null ? config()->string('payments.hosted_fallbacks.address') : $address->address_line1.' '.$address->district_name.'/'.$address->province_name,
            city: (string) ($address->province_name ?? config()->string('payments.hosted_fallbacks.city')),
            country: $this->countryName((string) ($address->country_code ?? config()->string('payments.hosted_fallbacks.country_code'))),
            zipCode: (string) ($address->postal_code ?? config()->string('payments.hosted_fallbacks.zip_code')),
            lines: $lines,
            okUrl: $page,
            failUrl: $page,
            callbackUrl: $callbackUrl,
            locale: $order->locale,
        );
    }

    /**
     * The English region name the card forms expect ("TR" becomes "Turkey").
     */
    private function countryName(string $countryCode): string
    {
        $name = config()->array('payments.hosted_country_names')[$countryCode] ?? Locale::getDisplayRegion('-'.$countryCode, 'en');

        return $name === '' ? $countryCode : (string) $name;
    }
}
