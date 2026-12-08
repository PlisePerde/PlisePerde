<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Contracts\OutboxHandler;

/**
 * Cuts the return or cancellation document for a finished refund; only the refunded lines and amount are credited
 * (DOK-29, TCB-20). Safe to repeat: the document is keyed by the refund.
 */
final readonly class InvoiceCreditRequestedHandler implements OutboxHandler
{
    public function __construct(private InvoiceIssuer $issuer) {}

    public function handle(string $eventId, array $payload): void
    {
        $this->issuer->issueCredit((string) $payload['refund_public_id']);
    }
}
