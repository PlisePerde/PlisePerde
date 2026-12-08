<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Contracts\OutboxHandler;
use App\Models\Order;

/**
 * Cuts the sale document once an order is placed (DOK-28). Safe to repeat: the document is keyed by the order.
 */
final readonly class InvoiceRequestedHandler implements OutboxHandler
{
    public function __construct(private InvoiceIssuer $issuer) {}

    public function handle(string $eventId, array $payload): void
    {
        $order = Order::query()->where('public_id', (string) $payload['order_public_id'])->firstOrFail();

        $this->issuer->issueSale($order);
    }
}
