<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Contracts\EInvoiceProvider;
use App\Data\Invoicing\DocumentStatus;
use App\Enums\InvoiceStatus;
use App\Exceptions\Invoicing\IntegratorBusyException;
use App\Exceptions\Invoicing\InvoiceException;
use App\Models\Invoice;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\ShopClock;
use Illuminate\Support\Facades\DB;

/**
 * Asks the integrator for the state of an issued document and lets the answer decide (J-03): the answer is kept on the row, and a
 * document the integrator cancelled or refused is recorded as cancelled, so it can no longer be downloaded and its order is listed
 * as without an invoice again. Any other answer leaves the document as it is.
 */
final readonly class InvoiceStatusCheck
{
    public function __construct(private InvoiceProviders $providers, private InvoiceCancellation $cancellation, private AuditLogger $audit, private ShopClock $clock) {}

    /**
     * Whether the integrator configured now is the one that cut the document, so its state can be asked for.
     */
    public function canAsk(Invoice $invoice): bool
    {
        $provider = $this->providers->current();

        return $provider instanceof EInvoiceProvider && $provider->key() === $invoice->provider && $invoice->provider_document_id !== null;
    }

    /**
     * @throws InvoiceException when the integrator is not the one that cut the document, or cannot answer
     * @throws IntegratorBusyException
     */
    public function run(Invoice $invoice, ?User $actor): DocumentStatus
    {
        $provider = $this->providers->current();

        if (! $provider instanceof EInvoiceProvider || ! $this->canAsk($invoice)) {
            throw InvoiceException::providerMismatch();
        }

        $status = $provider->status((string) $invoice->provider_document_id);
        DB::table('invoices')->where('id', $invoice->id)->update(['provider_state' => mb_substr($status->state, 0, 64), 'provider_state_checked_at' => now()]);
        $this->audit->record('invoice', 'status_checked', 'Invoice status asked at the provider', ['state' => $status->state], $invoice, $actor);

        $ending = $status->ending();

        if ($ending !== null && $invoice->status === InvoiceStatus::Issued->value) {
            $this->cancellation->record($invoice, $this->clock->today(), trim($ending.' '.$status->detail), $actor, InvoiceCancellation::BY_PROVIDER);
        }

        return $status;
    }
}
