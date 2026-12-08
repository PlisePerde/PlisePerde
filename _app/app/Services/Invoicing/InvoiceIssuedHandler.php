<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Contracts\OutboxHandler;

/**
 * Turns an `invoice.issued` outbox message into the customer's e-mail (TCB-18). Safe to repeat: the document row
 * remembers that it was e-mailed.
 */
final readonly class InvoiceIssuedHandler implements OutboxHandler
{
    public function __construct(private InvoiceIssuedNotice $notice) {}

    public function handle(string $eventId, array $payload): void
    {
        $this->notice->send((string) $payload['invoice_public_id']);
    }
}
