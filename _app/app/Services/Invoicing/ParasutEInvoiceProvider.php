<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Contracts\EInvoiceProvider;
use App\Contracts\RequiresInvoiceDetail;
use App\Data\Invoicing\ConnectionCheck;
use App\Data\Invoicing\DocumentStatus;
use App\Data\Invoicing\InvoiceBuyer;
use App\Data\Invoicing\InvoiceRequest;
use App\Data\Invoicing\InvoiceResult;
use App\Exceptions\Invoicing\IntegratorBusyException;
use App\Exceptions\Invoicing\InvoiceException;
use App\Services\Invoicing\Parasut\ParasutAccount;
use App\Services\Invoicing\Parasut\ParasutClient;
use App\Services\Invoicing\Parasut\ParasutInboxes;
use App\Services\Invoicing\Parasut\ParasutLegalizer;
use App\Services\Invoicing\Parasut\ParasutSalesInvoices;
use App\Services\Localization\ShopClock;

/**
 * Paraşüt API v4 driver (devhub.parasut.com; field-by-field sources in docs/02-architecture/integrations.md §2.5).
 * A document is a sales invoice made legal as an e-archive or e-invoice; its id here is `e_archives/{id}` or `e_invoices/{id}`.
 */
final readonly class ParasutEInvoiceProvider implements EInvoiceProvider, RequiresInvoiceDetail
{
    private const int HTTP_NO_CONTENT = 204;

    private const int HTTP_NOT_FOUND = 404;

    private const string DOCUMENT_ID_PATTERN = '/^(e_archives|e_invoices)\/(\d+)$/';

    public function __construct(
        private ParasutAccount $account,
        private ParasutClient $client,
        private ParasutSalesInvoices $invoices,
        private ParasutLegalizer $legalizer,
        private ParasutInboxes $inboxes,
        private ShopClock $clock,
    ) {}

    public function key(): string
    {
        return ParasutAccount::DRIVER;
    }

    public function scope(): string
    {
        return $this->account->value('company_id') ?? 'unconfigured';
    }

    public function isEInvoiceTaxpayer(string $taxNumber): bool
    {
        $this->assertConfigured();

        return $this->inboxes->addresses($taxNumber, $this->clock->today()) !== [];
    }

    public function issue(InvoiceRequest $request): InvoiceResult
    {
        try {
            $this->assertConfigured();

            if (! $request->buyer instanceof InvoiceBuyer || $request->lines === [] || $request->issueDate === null) {
                throw InvoiceException::requestIncomplete('the buyer, the lines or the date is missing.');
            }

            $document = $this->legalizer->document($request, $this->invoices->idFor($request));

            return InvoiceResult::issued($document['type'].'/'.$document['id'], $document['number']);
        } catch (IntegratorBusyException $exception) {
            return InvoiceResult::waiting($exception->getMessage());
        } catch (InvoiceException $exception) {
            return InvoiceResult::failed($exception->getMessage());
        }
    }

    /**
     * `GET /{type}/{id}/pdf` answers 204 until the file exists, then a JSON document with a short-lived `url`; the file is
     * downloaded at once and the address is never kept or handed to the customer.
     */
    public function pdf(string $documentId): string
    {
        $response = $this->client->get($this->path($documentId).'/pdf');

        if ($response->status() === self::HTTP_NO_CONTENT) {
            throw InvoiceException::pdfNotReady();
        }

        $url = $response->json('data.attributes.url');

        if (! $response->successful() || ! is_string($url) || $url === '') {
            throw InvoiceException::integrator($this->client->describe($response));
        }

        return $this->client->download($url);
    }

    /**
     * `GET /{type}/{id}/signed_ubl`: the XML, or 404 with the plain text "signed ubl is not ready" while it is prepared.
     */
    public function ubl(string $documentId): ?string
    {
        $response = $this->client->get($this->path($documentId).'/signed_ubl');

        if ($response->status() === self::HTTP_NOT_FOUND) {
            return null;
        }

        if (! $response->successful()) {
            throw InvoiceException::integrator($this->client->describe($response));
        }

        return $response->body();
    }

    public function status(string $documentId): DocumentStatus
    {
        $response = $this->client->get($this->path($documentId));
        $state = $response->json('data.attributes.status');

        if (! $response->successful() || ! is_string($state)) {
            throw InvoiceException::integrator($this->client->describe($response));
        }

        $detail = trim($response->json('data.attributes.status_code').' '.$response->json('data.attributes.status_message'));

        return new DocumentStatus($state, $detail === '' ? null : $detail);
    }

    /**
     * `GET /me?include=companies` (the one path without a company prefix): the token works and the user reaches the company.
     */
    public function checkConnection(): ConnectionCheck
    {
        try {
            $this->assertConfigured();
            $response = $this->client->get('me', ['include' => 'companies'], companyScoped: false);

            if (! $response->successful()) {
                return ConnectionCheck::failed((string) __('e_invoice.check.refused', ['detail' => $this->client->describe($response)]));
            }

            foreach ((array) $response->json('included') as $included) {
                if (is_array($included) && ($included['type'] ?? null) === 'companies' && (string) ($included['id'] ?? '') === $this->account->companyId()) {
                    return ConnectionCheck::ok((string) __('e_invoice.check.reachable', ['company' => $this->account->companyId()]));
                }
            }

            return ConnectionCheck::failed((string) __('e_invoice.check.no_access', ['company' => $this->account->companyId()]));
        } catch (IntegratorBusyException|InvoiceException $exception) {
            return ConnectionCheck::failed($exception->getMessage());
        }
    }

    /**
     * @return list<string>
     */
    public function missingCredentials(): array
    {
        return array_values(array_filter(
            array_map(strval(...), config()->array('invoicing.credentials.'.$this->key())),
            fn (string $key): bool => $this->account->value($key) === null,
        ));
    }

    private function assertConfigured(): void
    {
        $missing = $this->missingCredentials();

        if ($missing !== []) {
            throw InvoiceException::integrator((string) __('e_invoice.check.missing', ['fields' => ParasutCredentialNames::listed($missing)]));
        }
    }

    private function path(string $documentId): string
    {
        if (preg_match(self::DOCUMENT_ID_PATTERN, $documentId) !== 1) {
            throw InvoiceException::integrator('Not a Paraşüt document id.');
        }

        return $documentId;
    }
}
