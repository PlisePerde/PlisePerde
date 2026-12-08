<?php

declare(strict_types=1);

namespace App\Services\Invoicing\Parasut;

use App\Data\Invoicing\InvoiceRequest;
use App\Exceptions\Invoicing\IntegratorBusyException;
use App\Exceptions\Invoicing\InvoiceException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Sleep;

/**
 * Makes a Paraşüt sales invoice legal as an e-archive (`POST /e_archives`) or e-invoice (`POST /e_invoices`). Both answer
 * 202 with a trackable job: the document exists only once `GET /trackable_jobs/{id}` says `done`. The job id is kept for
 * as long as Paraşüt keeps the job, so a later attempt follows the same job instead of starting a second one.
 */
final readonly class ParasutLegalizer
{
    private const int HTTP_ACCEPTED = 202;

    private const int HTTP_NOT_FOUND = 404;

    private const array DOCUMENT_TYPES = ['e_archives', 'e_invoices'];

    public function __construct(private ParasutClient $client, private ParasutPayloads $payloads, private ParasutSalesInvoices $invoices, private ParasutInboxes $inboxes) {}

    /**
     * @return array{type: string, id: string, number: string}
     */
    public function document(InvoiceRequest $request, string $salesInvoiceId): array
    {
        $document = $this->active($salesInvoiceId);

        if ($document === null) {
            $this->finishJob($request, $salesInvoiceId);
            $document = $this->active($salesInvoiceId) ?? throw new IntegratorBusyException('Paraşüt finished the job but the document is not attached yet.');
        }

        if ($document['number'] === '') {
            throw new IntegratorBusyException('Paraşüt has not numbered the document yet.');
        }

        return $document;
    }

    /**
     * @return array{type: string, id: string, number: string}|null
     */
    private function active(string $salesInvoiceId): ?array
    {
        $shown = $this->invoices->show($salesInvoiceId);
        $reference = $shown['data']['relationships']['active_e_document']['data'] ?? null;

        if (! is_array($reference) || ! in_array($reference['type'] ?? null, self::DOCUMENT_TYPES, true) || ! is_scalar($reference['id'] ?? null)) {
            return null;
        }

        $number = $shown['data']['attributes']['invoice_no'] ?? '';

        foreach ((array) ($shown['included'] ?? []) as $included) {
            if (is_array($included) && ($included['type'] ?? null) === $reference['type'] && (string) ($included['id'] ?? '') === (string) $reference['id'] && is_string($included['attributes']['invoice_number'] ?? null) && $included['attributes']['invoice_number'] !== '') {
                $number = $included['attributes']['invoice_number'];
            }
        }

        return ['type' => (string) $reference['type'], 'id' => (string) $reference['id'], 'number' => is_scalar($number) ? (string) $number : ''];
    }

    private function finishJob(InvoiceRequest $request, string $salesInvoiceId): void
    {
        $key = 'parasut:job:'.hash('sha256', $request->operationKey);
        $jobId = Cache::get($key);

        if (! is_string($jobId)) {
            $jobId = $this->start($request, $salesInvoiceId);
            Cache::put($key, $jobId, now()->addMinutes(config()->integer('invoicing.parasut.job_ttl_minutes')));
        }

        $attempts = config()->integer('invoicing.parasut.job_poll_attempts');

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            $response = $this->client->get('trackable_jobs/'.$jobId);

            if ($response->status() === self::HTTP_NOT_FOUND) {
                // Paraşüt forgot the job: whether it made the document is read from the sales invoice by the caller.
                Cache::forget($key);

                return;
            }

            $status = $response->json('data.attributes.status');

            if ($status === 'done') {
                Cache::forget($key);

                return;
            }

            if ($status === 'error') {
                Cache::forget($key);
                $errors = array_filter((array) $response->json('data.attributes.errors'), is_string(...));

                throw InvoiceException::integrator('Paraşüt could not create the e-document: '.($errors === [] ? 'no reason given' : implode('; ', $errors)));
            }

            if ($status !== 'running') {
                throw InvoiceException::integrator($this->client->describe($response));
            }

            if ($attempt < $attempts) {
                Sleep::for(config()->integer('invoicing.parasut.job_poll_sleep_ms'))->milliseconds();
            }
        }

        throw new IntegratorBusyException('Paraşüt is still creating the e-document.');
    }

    private function start(InvoiceRequest $request, string $salesInvoiceId): string
    {
        $response = $request->documentType === 'e_invoice'
            ? $this->client->post('e_invoices', $this->payloads->eInvoice($salesInvoiceId, $this->inboxAddress($request)))
            : $this->client->post('e_archives', $this->payloads->eArchive($request, $salesInvoiceId));

        $jobId = $response->json('data.id');

        if ($response->status() !== self::HTTP_ACCEPTED || ! is_scalar($jobId)) {
            throw InvoiceException::integrator($this->client->describe($response));
        }

        return (string) $jobId;
    }

    private function inboxAddress(InvoiceRequest $request): string
    {
        $taxNumber = $request->buyerTaxNumber ?? throw InvoiceException::requestIncomplete('an e-invoice needs the buyer\'s tax number.');
        $addresses = $this->inboxes->addresses($taxNumber, (string) $request->issueDate);

        return $addresses[0] ?? throw InvoiceException::integrator('The buyer has no e-invoice inbox on the document date any more; the document type must be decided again.');
    }
}
