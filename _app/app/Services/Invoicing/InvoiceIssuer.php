<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Contracts\EInvoiceProvider;
use App\Contracts\RequiresInvoiceDetail;
use App\Data\Invoicing\InvoiceRequest;
use App\Data\Invoicing\InvoiceResult;
use App\Enums\CustomerType;
use App\Enums\InvoiceStatus;
use App\Enums\OrderAddressKind;
use App\Exceptions\Invoicing\IntegratorBusyException;
use App\Exceptions\Invoicing\InvoiceException;
use App\Models\Order;
use App\Services\Checkout\BillingRules;
use App\Services\Outbox\Outbox;
use App\Services\Regions\BaseCurrency;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;
use Throwable;

/**
 * Cuts the legal documents through the integrator (DOK-28, DOK-29, TCB-20). One order has one sale document and each
 * refund has one credit document: both are keyed by an operation key, so a repeat of the same event returns the same
 * row. A failed call keeps the row as `failed`, alerts the staff once and throws, so the outbox retries; a call the
 * integrator has accepted but not finished keeps it `pending`. The order flow never waits for either.
 * Without a configured driver the row waits as `pending` for a manual entry (Q-94 interim). Foreign currency orders
 * get no document until the accountant decides (Q-15); a sale delivered abroad waits as a manual row for the accounting
 * staff (InvoiceDestination). Both are listed under "orders without an invoice" (UninvoicedOrders).
 */
final readonly class InvoiceIssuer
{
    private const string SALE_KEY_PREFIX = 'invoice:sale:';

    public function __construct(private BaseCurrency $baseCurrency, private InvoiceProviders $providers, private Outbox $outbox, private InvoiceRequestFactory $requests, private InvoiceFailureAlert $alert, private CreditBreakdown $breakdown, private InvoiceDestination $destination) {}

    public function issueSale(Order $order): ?string
    {
        // A free order (a fabric sample, a warranty part) is not a sale: no document is asked for and no document number is used up.
        if ($order->currency_code !== $this->baseCurrency->code() || (int) $order->total_minor <= 0) {
            return null;
        }

        $publicId = $this->ensure(self::SALE_KEY_PREFIX.$order->public_id, $order->id, 'sale', null, (int) $order->total_minor, (int) $order->tax_minor, $order->currency_code);
        $this->process($publicId);

        return $publicId;
    }

    /**
     * A new sale document in place of one the integrator cancelled or refused (J-03). Its operation key names the document it
     * replaces, so asking twice returns the same new document and the integrator never cuts two.
     *
     * @return string public id of the new document
     *
     * @throws InvoiceException when the document is not a cancelled sale document, or already has its replacement
     */
    public function reissueSale(string $cancelledPublicId): string
    {
        $cancelled = DB::table('invoices')->where('public_id', $cancelledPublicId)->firstOrFail();

        if ($cancelled->kind !== 'sale' || $cancelled->status !== InvoiceStatus::Cancelled->value || ! str_starts_with((string) $cancelled->operation_key, self::SALE_KEY_PREFIX)) {
            throw InvoiceException::notCancelled();
        }

        $order = Order::query()->findOrFail((int) $cancelled->order_id);
        $current = $this->currentSale($order);

        if (! $current instanceof stdClass || (int) $current->id !== (int) $cancelled->id) {
            throw InvoiceException::replacementExists();
        }

        $publicId = $this->ensure(self::SALE_KEY_PREFIX.$order->public_id.':replaces:'.$cancelled->public_id, $order->id, 'sale', null, (int) $order->total_minor, (int) $order->tax_minor, $order->currency_code, (int) $cancelled->id);
        $this->process($publicId);

        return $publicId;
    }

    /**
     * The order's newest sale document, whether it stands, waits or was cancelled; the extra documents of a measurement correction are not it.
     */
    private function currentSale(Order $order): ?stdClass
    {
        return DB::table('invoices')->where('order_id', $order->id)->where('kind', 'sale')->where('operation_key', 'like', self::SALE_KEY_PREFIX.'%')->orderByDesc('id')->first();
    }

    public function issueCredit(string $refundPublicId): ?string
    {
        $refund = DB::table('refunds')->where('public_id', $refundPublicId)->firstOrFail();
        $order = Order::query()->findOrFail((int) $refund->order_id);

        if ($order->currency_code !== $this->baseCurrency->code()) {
            return null;
        }

        $sale = $this->currentSale($order);

        if (! $sale instanceof stdClass || $sale->status !== InvoiceStatus::Issued->value) {
            throw InvoiceException::saleNotIssued($order->public_id);
        }

        // A refund of lines carries their own stored tax (IAD-39, TCB-20); a bare amount takes the order's proportion.
        $tax = $this->breakdown->ofRefund($refundPublicId)['tax'] ?? $this->creditTax($order, (int) $refund->amount_minor);
        $kind = $refund->return_id === null ? 'cancellation' : 'return';
        $publicId = $this->ensure('invoice:credit:'.$refundPublicId, $order->id, $kind, (int) $sale->id, (int) $refund->amount_minor, $tax, $order->currency_code);
        $this->process($publicId);

        return $publicId;
    }

    /**
     * Brings the order's documents in line with a changed order total after the on-site measurement (Q-48). A sale document that is not
     * issued yet simply takes the new amounts; one that is issued gets a supplementary sale document for a rise, or a credit document (tied to
     * it) for a drop. Keyed by the measurement visit, so repeating the call never cuts a second document.
     *
     * @return string|null public id of the extra document, null when nothing extra was needed
     */
    public function adjustForMeasurement(Order $order, string $visitPublicId, int $deltaTotalMinor, int $deltaTaxMinor): ?string
    {
        $sale = $this->currentSale($order);

        if (! $this->baseCurrency->is($order->currency_code) || $deltaTotalMinor === 0 || ! $sale instanceof stdClass) {
            return null;
        }

        if ($sale->status !== InvoiceStatus::Issued->value) {
            DB::table('invoices')->where('id', $sale->id)->where('status', '<>', InvoiceStatus::Issued->value)->update(['total_minor' => (int) $order->total_minor, 'tax_minor' => (int) $order->tax_minor, 'updated_at' => now()]);

            return null;
        }

        $publicId = $this->ensure('invoice:measurement:'.$visitPublicId, $order->id, $deltaTotalMinor > 0 ? 'sale' : 'cancellation', $deltaTotalMinor > 0 ? null : (int) $sale->id, abs($deltaTotalMinor), max(0, abs($deltaTaxMinor)), $order->currency_code);
        $this->process($publicId);

        return $publicId;
    }

    /**
     * Tries a pending or failed document again (admin action, outbox retry).
     */
    public function process(string $invoicePublicId): void
    {
        $invoice = DB::table('invoices')->where('public_id', $invoicePublicId)->firstOrFail();

        if ($invoice->status === InvoiceStatus::Issued->value || $invoice->status === InvoiceStatus::Cancelled->value) {
            return;
        }

        $provider = $this->providers->current();

        if (! $provider instanceof EInvoiceProvider) {
            return;
        }

        $order = Order::query()->findOrFail((int) $invoice->order_id);

        if ($this->destination->needsApproval($order)) {
            return;
        }
        $documentType = (string) $invoice->document_type;

        try {
            $taxNumber = $this->buyerTaxNumber($order);
            $documentType = $taxNumber !== null && $provider->isEInvoiceTaxpayer($taxNumber) ? 'e_invoice' : 'e_archive';
            $result = $provider->issue($this->request($invoice, $order, $provider, $documentType, $taxNumber));
        } catch (IntegratorBusyException $exception) {
            $result = InvoiceResult::waiting($exception->getMessage());
        } catch (InvoiceException $exception) {
            $result = InvoiceResult::failed($exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);
            $result = InvoiceResult::failed('Unexpected '.class_basename($exception).' while calling the integrator.');
        }

        if (! $result->issued) {
            $recorded = DB::table('invoices')->where('id', $invoice->id)->whereNotIn('status', [InvoiceStatus::Issued->value, InvoiceStatus::Cancelled->value])
                ->update(['status' => $result->waiting ? InvoiceStatus::Pending->value : InvoiceStatus::Failed->value, 'last_error' => Str::limit((string) $result->error, 480, ''), 'updated_at' => now()]);

            // Another run issued or cancelled this document while the integrator was called: its result stands, nothing is overwritten or alerted.
            if ($recorded === 0) {
                return;
            }

            if (! $result->waiting) {
                $this->alert->notify((int) $invoice->id, $order->order_number);
            }

            throw InvoiceException::providerFailed((string) $result->error);
        }

        DB::transaction(function () use ($invoice, $invoicePublicId, $documentType, $provider, $result): void {
            $changed = DB::table('invoices')->where('id', $invoice->id)->where('status', '!=', InvoiceStatus::Issued->value)->update([
                'status' => InvoiceStatus::Issued->value, 'document_type' => $documentType, 'provider' => $provider->key(), 'provider_scope' => $provider->scope(), 'provider_document_id' => $result->documentId,
                'document_number' => $result->documentNumber, 'issued_at' => now(), 'last_error' => null, 'failure_alerted_at' => null, 'updated_at' => now(),
            ]);
            $this->announce($changed, $invoicePublicId);
        });
    }

    /**
     * Records a document cut outside the system while no integrator is configured (Q-94 interim).
     *
     * @param  CarbonImmutable|null  $issuedAt  the date written on the document; the moment of entry when the caller has none
     */
    public function markIssuedManually(string $invoicePublicId, string $documentNumber, ?CarbonImmutable $issuedAt = null): void
    {
        DB::transaction(function () use ($invoicePublicId, $documentNumber, $issuedAt): void {
            $changed = DB::table('invoices')->where('public_id', $invoicePublicId)->where('provider', 'manual')->where('status', 'pending')
                ->update(['status' => InvoiceStatus::Issued->value, 'document_number' => $documentNumber, 'issued_at' => ($issuedAt ?? CarbonImmutable::now())->utc(), 'updated_at' => now()]);

            if ($changed !== 1) {
                throw InvoiceException::notManual();
            }

            $this->announce($changed, $invoicePublicId);
        });
    }

    /**
     * Queues the customer's e-mail in the same transaction that issued the document, only for the call that issued it
     * (TCB-18); the outbox retries a failed send.
     */
    private function announce(int $changedRows, string $invoicePublicId): void
    {
        if ($changedRows === 1) {
            $this->outbox->publish('invoice.issued', 'invoice:'.$invoicePublicId, ['v' => 1, 'invoice_public_id' => $invoicePublicId]);
        }
    }

    private function ensure(string $operationKey, int $orderId, string $kind, ?int $relatedId, int $total, int $tax, string $currency, ?int $replacesId = null): string
    {
        $existing = DB::table('invoices')->where('operation_key', $operationKey)->value('public_id');

        if (is_string($existing)) {
            return $existing;
        }

        $provider = $this->destination->needsApproval(Order::query()->findOrFail($orderId)) ? null : $this->providers->current();
        $publicId = Str::upper((string) Str::ulid());
        try {
            DB::table('invoices')->insert([
                'public_id' => $publicId, 'order_id' => $orderId, 'kind' => $kind, 'related_invoice_id' => $relatedId, 'document_type' => 'e_archive',
                'provider' => $provider?->key() ?? 'manual', 'provider_scope' => $provider?->scope() ?? 'none', 'operation_key' => $operationKey, 'status' => InvoiceStatus::Pending->value,
                'currency_code' => $currency, 'total_minor' => $total, 'tax_minor' => $tax, 'replaces_invoice_id' => $replacesId, 'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // The outbox worker and a manual retry came together; the other one's document is the one.
            return (string) DB::table('invoices')->where('operation_key', $operationKey)->value('public_id');
        }

        return $publicId;
    }

    /**
     * The tax inside a refund, in the same proportion as in the order total (half-up), so the credit document never
     * carries more tax than the sale it corrects.
     */
    private function creditTax(Order $order, int $amountMinor): int
    {
        $total = (int) $order->total_minor;

        return $total <= 0 ? 0 : intdiv($amountMinor * (int) $order->tax_minor * 2 + $total, 2 * $total);
    }

    /**
     * A real integrator gets the buyer and the lines; a stand-in only the totals.
     */
    private function request(stdClass $invoice, Order $order, EInvoiceProvider $provider, string $documentType, ?string $taxNumber): InvoiceRequest
    {
        $related = $invoice->related_invoice_id === null ? null : (string) DB::table('invoices')->where('id', $invoice->related_invoice_id)->value('document_number');

        if ($provider instanceof RequiresInvoiceDetail) {
            return $this->requests->make($invoice, $order, $documentType, $related, $taxNumber);
        }

        return new InvoiceRequest(
            (string) $invoice->operation_key, (string) $invoice->kind, $documentType, $order->order_number, (string) $invoice->currency_code,
            (int) $invoice->total_minor, (int) $invoice->tax_minor, $related, $taxNumber,
        );
    }

    /**
     * Only a Turkish company with a Turkish tax number can be an e-invoice taxpayer; a foreign company's VAT identifier never is.
     */
    private function buyerTaxNumber(Order $order): ?string
    {
        $tax = DB::table('order_addresses')->where('order_id', $order->id)->where('kind', OrderAddressKind::Billing->value)->where('customer_type', CustomerType::Corporate->value)->where('country_code', config()->string('invoicing.domestic_country'))->whereNotNull('tax_number')->orderBy('id')->value('tax_number');

        return is_string($tax) && preg_match(BillingRules::DOMESTIC_TAX_NUMBER, $tax) === 1 ? $tax : null;
    }
}
