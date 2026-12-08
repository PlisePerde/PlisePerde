<?php

declare(strict_types=1);

namespace App\Services\Invoicing\Parasut;

use App\Exceptions\Invoicing\IntegratorBusyException;
use App\Exceptions\Invoicing\InvoiceException;

/**
 * The buyer's e-invoice inboxes on the document date (`GET /e_invoice_inbox_checks`, required `tax_number` and
 * `issue_date`). A filled list means e-invoice, an empty one e-archive. 422 means the buyer's account is closed and no
 * document may be cut with this date; 503 means the check could not be made and nothing may be sent meanwhile. The older
 * `/e_invoice_inboxes` endpoint is deprecated and not used.
 */
final readonly class ParasutInboxes
{
    private const int HTTP_UNPROCESSABLE = 422;

    private const int HTTP_UNAVAILABLE = 503;

    public function __construct(private ParasutClient $client) {}

    /**
     * @return list<string> inbox addresses (`e_invoice_address`)
     */
    public function addresses(string $taxNumber, string $issueDate): array
    {
        $response = $this->client->get('e_invoice_inbox_checks', ['tax_number' => $taxNumber, 'issue_date' => $issueDate]);

        if ($response->status() === self::HTTP_UNAVAILABLE) {
            throw new IntegratorBusyException('Paraşüt cannot check the buyer\'s e-document account right now.');
        }

        if ($response->status() === self::HTTP_UNPROCESSABLE) {
            throw InvoiceException::integrator('No document can be cut to this buyer with this date: '.$this->client->describe($response));
        }

        if (! $response->successful()) {
            throw InvoiceException::integrator($this->client->describe($response));
        }

        $addresses = [];

        foreach ((array) $response->json('data') as $inbox) {
            $address = is_array($inbox) ? ($inbox['attributes']['e_invoice_address'] ?? null) : null;

            if (is_string($address) && $address !== '') {
                $addresses[] = $address;
            }
        }

        return $addresses;
    }
}
