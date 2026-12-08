<?php

declare(strict_types=1);

namespace App\Services\Invoicing\Parasut;

use App\Data\Invoicing\InvoiceBuyer;
use App\Data\Invoicing\InvoiceLine;
use App\Data\Invoicing\InvoiceRequest;
use App\Exceptions\Invoicing\InvoiceException;
use App\Settings\GeneralSettings;
use Ramsey\Uuid\Uuid;

/**
 * JSON:API request bodies of Paraşüt API v4. Every attribute name and enum value here is taken from the OpenAPI document
 * (devhub.parasut.com/openapi.json 4.1.0: ContactAttributes, ProductAttributes, SalesInvoiceAttributes,
 * SalesInvoiceDetailAttributes, EArchiveFormAttributes, EInvoiceFormAttributes); see docs/02-architecture/integrations.md §2.5.
 */
final readonly class ParasutPayloads
{
    private const string KEY_NAMESPACE = 'urn:e-invoice:';

    public function __construct(private ParasutAccount $account, private GeneralSettings $general) {}

    /**
     * The idempotency key Paraşüt asks for must be a UUID; ours is derived from the operation key, so a repeat sends the same one.
     */
    public function referenceKey(InvoiceRequest $request): string
    {
        return Uuid::uuid5(Uuid::NAMESPACE_URL, self::KEY_NAMESPACE.$request->operationKey)->toString();
    }

    /**
     * @return array<string, mixed>
     */
    public function contact(InvoiceBuyer $buyer): array
    {
        return ['data' => ['type' => 'contacts', 'attributes' => $this->filled([
            'name' => $buyer->name,
            'account_type' => 'customer',
            'contact_type' => $buyer->isCompany ? 'company' : 'person',
            'email' => $buyer->email,
            'tax_number' => $buyer->taxNumber,
            'tax_office' => $buyer->taxOffice,
            'address' => $buyer->address,
            'district' => $buyer->district,
            'city' => $buyer->city,
            'postal_code' => $buyer->postalCode,
            'phone' => $buyer->phone,
            'is_abroad' => $buyer->countryCode !== config()->string('invoicing.domestic_country'),
        ])]];
    }

    /**
     * @return array<string, mixed>
     */
    public function product(InvoiceLine $line, InvoiceRequest $request): array
    {
        return ['data' => ['type' => 'products', 'attributes' => [
            'name' => $line->name,
            'code' => $line->code,
            'vat_rate' => $line->ratePercent(),
            'currency' => $this->currency($request),
        ]]];
    }

    /**
     * @param  array<int, string>  $productIds  product id per line index
     * @return array<string, mixed>
     */
    public function salesInvoice(InvoiceRequest $request, string $contactId, array $productIds): array
    {
        $buyer = $request->buyer ?? throw InvoiceException::requestIncomplete('the buyer is missing.');
        $locale = config()->string('invoicing.document_locale');
        $isCredit = $request->kind !== 'sale';

        $attributes = $this->filled([
            'item_type' => $isCredit ? 'refund' : 'invoice',
            'description' => (string) __('e_invoice.document.description', ['order' => $request->orderNumber], $locale),
            'issue_date' => $request->issueDate,
            'currency' => $this->currency($request),
            'order_no' => $request->orderNumber,
            'order_date' => $request->orderDate,
            'billing_address' => $buyer->address,
            'billing_postal_code' => $buyer->postalCode,
            'billing_phone' => $buyer->phone,
            'tax_office' => $buyer->taxOffice,
            'tax_number' => $buyer->taxNumber,
            'city' => $buyer->city,
            'district' => $buyer->district,
            'is_abroad' => $buyer->countryCode !== config()->string('invoicing.domestic_country'),
            'invoice_note' => $isCredit && $request->relatedDocumentNumber !== null ? (string) __('e_invoice.document.credit_note', ['number' => $request->relatedDocumentNumber], $locale) : null,
        ]);

        $details = [];

        foreach ($request->lines as $index => $line) {
            $details[] = [
                'type' => 'sales_invoice_details',
                'attributes' => $this->detail($line, $request, $locale),
                'relationships' => ['product' => ['data' => ['type' => 'products', 'id' => $productIds[$index]]]],
            ];
        }

        return ['data' => ['type' => 'sales_invoices', 'attributes' => $attributes, 'relationships' => [
            'contact' => ['data' => ['type' => 'contacts', 'id' => $contactId]],
            'details' => ['data' => $details],
            'external_reference_key' => ['data' => ['type' => 'external_reference_keys', 'attributes' => ['key' => $this->referenceKey($request)]]],
        ]]];
    }

    /**
     * The e-archive form of an internet sale; the relationship is named `sales_invoice` here.
     *
     * @return array<string, mixed>
     */
    public function eArchive(InvoiceRequest $request, string $salesInvoiceId): array
    {
        $method = (string) $request->paymentMethod;
        $paymentType = config('invoicing.parasut.payment_types.'.$method);

        if (! is_string($paymentType)) {
            throw InvoiceException::requestIncomplete('the payment method has no e-archive payment type.');
        }

        $attributes = ['internet_sale' => $this->filled([
            'url' => $this->general->site_url,
            'payment_type' => $paymentType,
            'payment_platform' => config('invoicing.parasut.payment_platforms.'.$method),
            'payment_date' => $request->orderDate,
        ])];

        $carrier = $this->account->value('shipment_title');
        $carrierTaxNumber = $this->account->value('shipment_vkn');

        if ($carrier !== null && $carrierTaxNumber !== null) {
            $attributes['shipment'] = ['title' => $carrier, 'vkn' => $carrierTaxNumber, 'date' => $request->issueDate];
        }

        return ['data' => ['type' => 'e_archives', 'attributes' => $attributes, 'relationships' => [
            'sales_invoice' => ['data' => ['type' => 'sales_invoices', 'id' => $salesInvoiceId]],
        ]]];
    }

    /**
     * The e-invoice form; the relationship is named `invoice` here and `to` is the buyer's inbox address.
     *
     * @return array<string, mixed>
     */
    public function eInvoice(string $salesInvoiceId, string $inboxAddress): array
    {
        return ['data' => ['type' => 'e_invoices', 'attributes' => ['scenario' => $this->account->scenario(), 'to' => $inboxAddress], 'relationships' => [
            'invoice' => ['data' => ['type' => 'sales_invoices', 'id' => $salesInvoiceId]],
        ]]];
    }

    /**
     * Minor units as the decimal number Paraşüt expects. The only place money becomes a float: the API takes JSON decimals, and a
     * double prints back as exactly the two-decimal amount for any sum a document can reach (ParasutAmountTest); nothing is
     * calculated with the float, and the returned total is rounded back to minor units and compared (ParasutSalesInvoices::assertTotal).
     */
    public function amount(int $minor, int $exponent): int|float
    {
        $scale = 10 ** $exponent;

        return $minor % $scale === 0 ? intdiv($minor, $scale) : $minor / $scale;
    }

    /**
     * A line keeps its quantity when the unit price is exact in minor units; otherwise it goes as one unit with the
     * quantity in the description, so the line total never drifts by a rounding.
     *
     * @return array<string, mixed>
     */
    private function detail(InvoiceLine $line, InvoiceRequest $request, string $locale): array
    {
        $exact = $line->quantity > 0 && $line->netMinor % $line->quantity === 0;

        return $this->filled([
            'quantity' => $exact ? $line->quantity : 1,
            'unit_price' => $this->amount($exact ? intdiv($line->netMinor, $line->quantity) : $line->netMinor, $request->currencyExponent),
            'vat_rate' => $line->ratePercent(),
            'description' => $exact ? null : trans_choice('e_invoice.document.pieces', $line->quantity, ['count' => $line->quantity], $locale),
        ]);
    }

    private function currency(InvoiceRequest $request): string
    {
        $currency = config('invoicing.parasut.currencies.'.$request->currencyCode);

        return is_string($currency) ? $currency : throw InvoiceException::requestIncomplete('Paraşüt has no code for the currency '.$request->currencyCode.'.');
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function filled(array $attributes): array
    {
        return array_filter($attributes, static fn (mixed $value): bool => $value !== null && $value !== '');
    }
}
