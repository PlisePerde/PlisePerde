<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Data\Invoicing\InvoiceBuyer;
use App\Data\Invoicing\InvoiceLine;
use App\Data\Invoicing\InvoiceRequest;
use App\Enums\CustomerType;
use App\Enums\OrderAddressKind;
use App\Exceptions\Invoicing\InvoiceException;
use App\Models\Order;
use App\Services\Identity\NationalId;
use App\Services\Localization\ShopClock;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Turns an `invoices` row and its order into the request an integrator cuts (DOK-28). The lines are the order's own
 * snapshots and must add up to the document total to the last minor unit; an order that does not is refused, never
 * rounded into shape. A credit document is one line for the refunded amount at the order's single tax rate (TCB-20).
 */
final readonly class InvoiceRequestFactory
{
    public function __construct(private ShopClock $clock, private CreditBreakdown $breakdown) {}

    public function make(stdClass $invoice, Order $order, string $documentType, ?string $relatedDocumentNumber, ?string $buyerTaxNumber): InvoiceRequest
    {
        $total = (int) $invoice->total_minor;
        $tax = (int) $invoice->tax_minor;
        $lines = $invoice->kind === 'sale' && ! $this->isMeasurementSupplement($invoice) ? $this->saleLines($order) : ($this->refundedLines($invoice, $order) ?? [$this->creditLine($order, $total, $tax, $invoice->kind === 'sale')]);

        $this->assertLinesMatch($lines, $total, $tax);

        return new InvoiceRequest(
            (string) $invoice->operation_key, (string) $invoice->kind, $documentType, $order->order_number, (string) $invoice->currency_code, $total, $tax,
            $relatedDocumentNumber, $buyerTaxNumber, $this->buyer($order), $lines, $this->clock->today(), $this->orderDate($order),
            $order->payment_method->value, (int) $order->currency_exponent,
        );
    }

    /**
     * @return list<InvoiceLine>
     */
    private function saleLines(Order $order): array
    {
        // ADR-0120: the cash on delivery fee (ODM-36) is not offered at launch, so no order carries one; a fee row means a
        // missing tax and document design, and is refused instead of being invoiced wrongly.
        if ((int) DB::table('orders')->where('id', $order->id)->value('cash_on_delivery_fee_minor') > 0) {
            throw InvoiceException::requestIncomplete('the cash on delivery fee has no document line yet.');
        }

        $lines = [];

        foreach (DB::table('order_items')->where('order_id', $order->id)->orderBy('line_no')->get() as $item) {
            [$numerator, $denominator] = $this->rate(DB::table('order_item_tax_lines')->where('order_item_id', $item->id)->orderBy('sequence')->get()->all());
            $name = trim($item->product_title_snapshot.' '.($item->variant_title_snapshot ?? ''));
            $lines[] = new InvoiceLine((string) $item->sku_snapshot, $name, (int) $item->quantity, (int) $item->net_minor, (int) $item->tax_minor, $numerator, $denominator);
        }

        if ((int) $order->shipping_net_minor > 0) {
            $taxLines = DB::table('order_shipping_tax_lines')->where('order_id', $order->id)->orderBy('sequence')->get()->all();
            [$numerator, $denominator] = $this->rate($taxLines);
            $shippingTax = array_sum(array_map(static fn (stdClass $line): int => (int) $line->tax_minor, $taxLines));
            $lines[] = new InvoiceLine(config()->string('invoicing.lines.shipping_code'), $this->label('shipping'), 1, (int) $order->shipping_net_minor, $shippingTax, $numerator, $denominator);
        }

        return $lines;
    }

    /**
     * The supplementary sale document of a measurement price rise (Q-48) covers only the difference, so it is one line like a credit.
     */
    private function isMeasurementSupplement(stdClass $invoice): bool
    {
        return str_starts_with((string) $invoice->operation_key, 'invoice:measurement:');
    }

    /**
     * One credit line per refunded order line, each with its own tax rate, plus the refunded delivery cost; so a refund of a mixed
     * rate order can be documented. Null when the refund has no line breakdown.
     *
     * @return list<InvoiceLine>|null
     */
    private function refundedLines(stdClass $invoice, Order $order): ?array
    {
        $refund = $this->breakdown->refundOf((string) $invoice->operation_key);
        $parts = $refund === null ? null : $this->breakdown->ofRefund($refund);

        if ($parts === null) {
            return null;
        }

        $lines = array_map(function (stdClass $item): InvoiceLine {
            [$numerator, $denominator] = $this->rate(DB::table('order_item_tax_lines')->where('order_item_id', $item->order_item_id)->orderBy('sequence')->get()->all());

            return new InvoiceLine((string) $item->sku_snapshot, trim($item->product_title_snapshot.' '.($item->variant_title_snapshot ?? '')), max(1, (int) $item->quantity), (int) $item->amount_minor - (int) $item->tax_minor, (int) $item->tax_minor, $numerator, $denominator);
        }, $parts['items']);

        if ($parts['shipping_gross'] > 0) {
            [$numerator, $denominator] = $this->rate(DB::table('order_shipping_tax_lines')->where('order_id', $order->id)->orderBy('sequence')->get()->all());
            $lines[] = new InvoiceLine(config()->string('invoicing.lines.shipping_code'), $this->label('shipping'), 1, $parts['shipping_gross'] - $parts['shipping_tax'], $parts['shipping_tax'], $numerator, $denominator);
        }

        return $lines;
    }

    private function creditLine(Order $order, int $total, int $tax, bool $supplement = false): InvoiceLine
    {
        $rates = [];

        foreach ([DB::table('order_item_tax_lines')->where('order_id', $order->id)->get(), DB::table('order_shipping_tax_lines')->where('order_id', $order->id)->get()] as $taxLines) {
            foreach ($taxLines as $line) {
                $rates[$line->rate_numerator.'/'.$line->rate_denominator] = [(int) $line->rate_numerator, (int) $line->rate_denominator];
            }
        }

        if (count($rates) > 1) {
            throw InvoiceException::requestIncomplete('the order mixes tax rates, so the refunded amount cannot be split into lines.');
        }

        [$numerator, $denominator] = array_first($rates) ?? [0, 1];

        return new InvoiceLine(config()->string($supplement ? 'invoicing.lines.supplement_code' : 'invoicing.lines.credit_code'), $this->label($supplement ? 'supplement' : 'credit', ['order' => $order->order_number]), 1, $total - $tax, $tax, $numerator, $denominator);
    }

    /**
     * @param  array<int, stdClass>  $taxLines
     * @return array{int, int}
     */
    private function rate(array $taxLines): array
    {
        if (count($taxLines) > 1) {
            throw InvoiceException::requestIncomplete('a line carries more than one tax.');
        }

        return $taxLines === [] ? [0, 1] : [(int) $taxLines[0]->rate_numerator, (int) $taxLines[0]->rate_denominator];
    }

    /**
     * @param  list<InvoiceLine>  $lines
     */
    private function assertLinesMatch(array $lines, int $total, int $tax): void
    {
        $net = array_sum(array_map(static fn (InvoiceLine $line): int => $line->netMinor, $lines));
        $lineTax = array_sum(array_map(static fn (InvoiceLine $line): int => $line->taxMinor, $lines));

        if ($lines === [] || $lineTax !== $tax || $net + $lineTax !== $total) {
            throw InvoiceException::requestIncomplete('the lines do not add up to the document total.');
        }
    }

    private function buyer(Order $order): InvoiceBuyer
    {
        $address = DB::table('order_addresses')->where('order_id', $order->id)->where('kind', OrderAddressKind::Billing->value)->orderBy('id')->first();
        $contact = DB::table('order_contacts')->where('order_id', $order->id)->first();

        if ($address === null) {
            throw InvoiceException::requestIncomplete('the order has no billing address.');
        }

        $isCompany = $address->customer_type === CustomerType::Corporate->value;
        $person = trim($address->first_name.' '.$address->last_name);
        $name = $isCompany && is_string($address->company_name) && $address->company_name !== '' ? $address->company_name : $person;

        if ($name === '') {
            throw InvoiceException::requestIncomplete('the billing address has no name.');
        }

        // A domestic person's e-archive document carries the T.C. identity number the member chose to give, else the placeholder (Q-125, ADR-0725).
        return new InvoiceBuyer(
            $name, $isCompany, $isCompany ? $this->filled($address->tax_number) : $this->personTaxNumber($address), $isCompany ? $this->filled($address->tax_office) : null, $this->filled($contact?->email),
            $this->filled($address->phone) ?? $this->filled($contact?->phone),
            trim(implode(' ', array_filter([$address->neighbourhood_name, $address->address_line1, $address->address_line2], static fn (mixed $part): bool => is_string($part) && $part !== ''))),
            $this->filled($address->district_name), $this->filled($address->province_name), $this->filled($address->postal_code), (string) $address->country_code,
        );
    }

    /**
     * The identity number an individual buyer's document carries: the valid one the member gave (decrypted only here), else the placeholder; none abroad.
     */
    private function personTaxNumber(stdClass $address): ?string
    {
        if ($address->country_code !== config()->string('invoicing.domestic_country')) {
            return null;
        }

        $cipher = $address->national_id ?? null;
        $given = is_string($cipher) && $cipher !== '' ? rescue(static fn (): string => Crypt::decryptString($cipher), null, false) : null;

        return is_string($given) && NationalId::isValid($given) ? $given : config()->string('invoicing.individual_placeholder_tax_number');
    }

    private function orderDate(Order $order): string
    {
        $placed = DB::table('orders')->where('id', $order->id)->value('placed_at');

        return $placed === null ? $this->clock->today() : Carbon::parse((string) $placed, 'UTC')->setTimezone($this->clock->now()->getTimezone())->toDateString();
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function label(string $key, array $replace = []): string
    {
        return (string) __('e_invoice.lines.'.$key, $replace, config()->string('invoicing.document_locale'));
    }

    private function filled(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
