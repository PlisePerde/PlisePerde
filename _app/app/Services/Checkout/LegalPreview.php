<?php

declare(strict_types=1);

namespace App\Services\Checkout;

use App\Data\Checkout\AddressData;
use App\Data\Checkout\CheckoutData;
use App\Data\Checkout\OrderDraft;
use App\Data\Legal\FilledLegalDocument;
use App\Data\Legal\LegalOrderFacts;
use App\Enums\TaxMode;
use App\Exceptions\Checkout\CartNotReadyException;
use App\Exceptions\Legal\LegalFillException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Services\Legal\LegalAcceptances;
use App\Services\Orders\LineOptions;
use stdClass;

/**
 * The contract and the pre-information form filled with the order about to be placed, shown on the payment page before the pay
 * button (MSF-02, SPT-29). It prices the cart with the order's own calculation and fills the texts with the same filler as the
 * stored copy; nothing is written.
 */
final readonly class LegalPreview
{
    public function __construct(private OrderDraftBuilder $drafts, private OrderRecorder $recorder, private LegalAcceptances $legal, private LineOptions $lineOptions) {}

    /**
     * @return array{documents: list<FilledLegalDocument>, fingerprint: string|null, total_minor: int, discount_minor: int, shipping_minor: int, tax_minor: int}|null null when the cart is empty
     *
     * @throws CartNotReadyException the cart cannot be ordered with these choices
     * @throws LegalFillException a seller detail the contract needs is missing in production (YSL-22)
     */
    public function for(Cart $cart, CheckoutData $data): ?array
    {
        $items = CartItem::query()->where('cart_id', $cart->id)->orderBy('id')->get();

        if ($items->isEmpty()) {
            return null;
        }

        $draft = $this->drafts->build($cart, $items, $data);
        $documents = $this->legal->filled($this->facts($cart, $draft, $data));

        return [
            'documents' => $documents,
            'fingerprint' => $documents === [] ? null : $this->legal->digest($documents),
            // The same amounts the order will be written with, so the summary stage shows what is confirmed.
            'total_minor' => $draft->totalMinor(),
            'discount_minor' => $draft->discountMinor,
            'shipping_minor' => $draft->shippingNetMinor(),
            'tax_minor' => $draft->taxMinor,
        ];
    }

    private function facts(Cart $cart, OrderDraft $draft, CheckoutData $data): LegalOrderFacts
    {
        /** @var list<stdClass> $lines */
        $lines = [];
        /** @var list<stdClass> $taxLines */
        $taxLines = [];

        foreach ($draft->lines as $lineNo => $line) {
            $discount = $line['discount'];
            $identity = $this->recorder->identity($line['config'], $cart->locale);
            $lines[] = (object) ([
                'line_no' => $lineNo,
                'variant_title_snapshot' => $this->lineOptions->variantTitle($line['config'], $cart->locale),
                'room_label' => $line['item']->room_label,
                'options_snapshot' => $this->lineOptions->snapshot($line['config'], $line['breakdown']->optionLines, $cart->locale),
                'quantity' => $line['quote']->quantity,
                'unit_price_snapshot_minor' => $line['quote']->unitNetMinor,
                'discount_minor' => $discount,
                'net_minor' => $line['quote']->lineNetMinor - $discount,
                'tax_minor' => $line['tax'],
                'total_minor' => $line['quote']->lineNetMinor - $discount + $line['tax'],
            ] + $identity);
            $taxLines[] = (object) ['rate_numerator' => $line['quote']->tax->rateNumerator, 'rate_denominator' => $line['quote']->tax->rateDenominator, 'tax_minor' => $line['tax']];
        }

        // The shipping tax is listed with the line taxes, exactly as the stored order keeps it in order_shipping_tax_lines.
        if ($draft->shippingRate !== null && $draft->shippingTaxMinor > 0) {
            $taxLines[] = (object) ['rate_numerator' => $draft->shippingRate['numerator'], 'rate_denominator' => $draft->shippingRate['denominator'], 'tax_minor' => $draft->shippingTaxMinor];
        }

        return new LegalOrderFacts(
            locale: $cart->locale,
            orderNumber: $this->legal->pendingNumber($cart->locale),
            placedAt: now(),
            currencyCode: $draft->zone->currency_code,
            currencyExponent: $draft->currencyExponent,
            contact: (object) ['first_name' => $data->firstName, 'last_name' => $data->lastName, 'phone' => $data->phone, 'email' => $data->email],
            shipping: $this->address($data->shipping),
            billing: $this->address($data->billing ?? $data->shipping),
            lines: collect($lines),
            taxLines: collect($taxLines),
            subtotalMinor: $draft->subtotalMinor,
            shippingNetMinor: $draft->shippingNetMinor(),
            shippingTaxMinor: $draft->shippingTaxMinor,
            codFeeMinor: 0,
            discountMinor: $draft->discountMinor,
            totalMinor: $draft->totalMinor(),
            paymentMethod: $data->paymentMethod,
            promisedDeliveryDate: $draft->promisedDate?->toDateString(),
            taxMode: $draft->zone->tax_mode ?? TaxMode::Domestic->value,
        );
    }

    private function address(AddressData $address): stdClass
    {
        return (object) [
            'first_name' => $address->firstName, 'last_name' => $address->lastName, 'company_name' => $address->companyName, 'tax_office' => $address->taxOffice, 'tax_number' => $address->taxNumber,
            'address_line1' => $address->addressLine1, 'address_line2' => $address->addressLine2, 'neighbourhood_name' => $address->neighbourhoodName,
            'district_name' => $address->districtName, 'province_name' => $address->provinceName, 'postal_code' => $address->postalCode,
        ];
    }
}
