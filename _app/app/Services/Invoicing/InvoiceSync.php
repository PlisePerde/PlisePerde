<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Contracts\EInvoiceProvider;
use App\Exceptions\Invoicing\IntegratorBusyException;
use App\Exceptions\Invoicing\InvoiceException;
use App\Models\Invoice;
use Throwable;

/**
 * The slow lane behind the outbox: documents the outbox gave up on are tried again, and issued documents whose PDF was
 * not ready at the time get their file (docs/03-domain/documents.md, "Entegratör PDF'i alınamadı"). Manual documents are
 * never touched.
 */
final readonly class InvoiceSync
{
    private const string MANUAL = 'manual';

    public function __construct(private InvoiceIssuer $issuer, private InvoiceFiles $files, private InvoiceStatusCheck $statuses, private InvoiceProviders $providers) {}

    /**
     * @return int documents issued in this run
     */
    public function retryUnissued(): int
    {
        $issued = 0;
        $before = now()->subMinutes(config()->integer('invoicing.retry.min_age_minutes'));

        foreach (Invoice::query()->whereIn('status', ['failed', 'pending'])->where('provider', '!=', self::MANUAL)->where('updated_at', '<=', $before)->orderBy('id')->limit(config()->integer('invoicing.retry.batch'))->get() as $invoice) {
            try {
                $this->issuer->process($invoice->public_id);
                $issued += (int) Invoice::query()->whereKey($invoice->id)->where('status', 'issued')->exists();
            } catch (InvoiceException) {
                // Recorded on the row by the issuer; the next run tries again.
            }
        }

        return $issued;
    }

    /**
     * @return int files stored in this run
     */
    public function fetchMissingFiles(): int
    {
        $stored = 0;

        foreach (Invoice::query()->where('status', 'issued')->whereNull('pdf_path')->where('provider', '!=', self::MANUAL)->whereNotNull('provider_document_id')->orderByDesc('id')->limit(config()->integer('invoicing.retry.batch'))->get() as $invoice) {
            try {
                $stored += (int) ($this->files->ensure($invoice) !== null);
            } catch (InvoiceException|IntegratorBusyException) {
                // Not ready yet; the next run asks again.
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $stored;
    }

    /**
     * Asks the integrator about issued documents it may have cancelled or refused since (J-03): the ones not asked about for
     * `invoicing.status_poll.recheck_hours`, never-asked first, then oldest answer first. A busy integrator ends the run.
     *
     * @return int documents asked about in this run
     */
    public function checkStatuses(): int
    {
        $provider = $this->providers->current();

        if (! $provider instanceof EInvoiceProvider) {
            return 0;
        }

        $asked = 0;
        $poll = 'invoicing.status_poll.';
        $invoices = Invoice::query()->where('status', 'issued')->where('provider', $provider->key())->where('provider_scope', $provider->scope())->whereNotNull('provider_document_id')
            ->where('created_at', '>=', now()->subDays(config()->integer($poll.'max_age_days')))
            ->where(static fn ($query) => $query->whereNull('provider_state_checked_at')->orWhere('provider_state_checked_at', '<=', now()->subHours(config()->integer($poll.'recheck_hours'))))
            ->orderByRaw('provider_state_checked_at IS NOT NULL')->orderBy('provider_state_checked_at')->orderBy('id')->limit(config()->integer($poll.'batch'))->get();

        foreach ($invoices as $invoice) {
            try {
                $this->statuses->run($invoice, null);
                $asked++;
            } catch (IntegratorBusyException) {
                break;
            } catch (InvoiceException) {
                // The integrator could not answer for this one; the next run asks again.
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $asked;
    }
}
