<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Contracts\OutboxHandler;
use App\Models\Order;

/**
 * Stores the order confirmation right after the order is created, before anything about it can change (documents.md §1).
 * A missing translation keeps the event waiting; repeating it keeps the first file.
 */
final readonly class OrderConfirmationHandler implements OutboxHandler
{
    public const string TOPIC = 'order.created';

    public function __construct(private OrderConfirmation $confirmation) {}

    public function handle(string $eventId, array $payload): void
    {
        $order = Order::query()->where('public_id', (string) ($payload['order_public_id'] ?? ''))->first();

        if ($order instanceof Order) {
            $this->confirmation->stored($order);
        }
    }
}
