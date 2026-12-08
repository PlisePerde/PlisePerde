<?php

declare(strict_types=1);

namespace App\Services\Invoicing\Parasut;

use App\Data\Invoicing\InvoiceRequest;
use App\Exceptions\Invoicing\InvoiceException;
use App\Services\Localization\ScaledDecimal;
use Illuminate\Http\Client\Response;

/**
 * The Paraşüt sales invoice behind a document, created at most once per operation key through `external_reference_key`
 * (`/sales_invoices`, `/sales_invoices/find_by_external_reference_key`). A return or cancellation is a sales invoice of
 * `item_type` `refund`. Paraşüt computes the totals itself, so its total is compared with ours before anything is
 * made legal: a difference stops the document.
 */
final readonly class ParasutSalesInvoices
{
    private const int HTTP_CREATED = 201;

    private const int HTTP_NOT_FOUND = 404;

    private const int HTTP_UNPROCESSABLE = 422;

    public function __construct(private ParasutClient $client, private ParasutPayloads $payloads, private ParasutDirectory $directory) {}

    /**
     * @return string the sales invoice id, with its total already checked
     */
    public function idFor(InvoiceRequest $request): string
    {
        $id = $this->existing($request) ?? $this->create($request);
        $this->assertTotal($this->show($id), $request, $id);

        return $id;
    }

    /**
     * @return array<string, mixed> the JSON:API document with `active_e_document` included
     */
    public function show(string $id): array
    {
        $response = $this->client->get('sales_invoices/'.$id, ['include' => 'active_e_document']);

        if (! $response->successful() || ! is_array($response->json('data'))) {
            throw InvoiceException::integrator($this->client->describe($response));
        }

        return (array) $response->json();
    }

    private function existing(InvoiceRequest $request): ?string
    {
        $response = $this->client->get('sales_invoices/find_by_external_reference_key', ['external_reference_key' => $this->payloads->referenceKey($request)]);

        if ($response->status() === self::HTTP_NOT_FOUND) {
            return null;
        }

        return $this->idOf($response);
    }

    private function create(InvoiceRequest $request): string
    {
        $buyer = $request->buyer ?? throw InvoiceException::requestIncomplete('the buyer is missing.');
        $contactId = $this->directory->contactId($buyer);
        $productIds = [];

        foreach ($request->lines as $index => $line) {
            $productIds[$index] = $this->directory->productId($line, $request);
        }

        $response = $this->client->post('sales_invoices', $this->payloads->salesInvoice($request, $contactId, $productIds));

        if ($response->status() === self::HTTP_CREATED) {
            return $this->idOf($response);
        }

        // The key was already used by an earlier attempt whose answer never reached us: the existing invoice is named in the error.
        if ($response->status() === self::HTTP_UNPROCESSABLE) {
            foreach ((array) $response->json('errors') as $error) {
                $known = is_array($error) ? ($error['meta']['sales_invoice_id'] ?? null) : null;

                if (is_scalar($known)) {
                    return (string) $known;
                }
            }
        }

        throw InvoiceException::integrator($this->client->describe($response));
    }

    private function idOf(Response $response): string
    {
        $id = $response->json('data.id');

        if (! $response->successful() || ! is_scalar($id)) {
            throw InvoiceException::integrator($this->client->describe($response));
        }

        return (string) $id;
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function assertTotal(array $document, InvoiceRequest $request, string $id): void
    {
        $total = $document['data']['attributes']['net_total'] ?? null;

        if (! is_int($total) && ! is_float($total) && ! is_string($total)) {
            throw InvoiceException::integrator('Paraşüt returned no total for sales invoice '.$id.'.');
        }

        $minor = ScaledDecimal::parse(ScaledDecimal::text($total), $request->currencyExponent)
            ?? throw InvoiceException::integrator('Paraşüt returned no total for sales invoice '.$id.'.');

        if ($minor !== $request->totalMinor) {
            throw InvoiceException::integrator('Paraşüt total ('.$minor.') differs from the document total ('.$request->totalMinor.') in minor units; sales invoice '.$id.' was left unlegalized.');
        }
    }
}
