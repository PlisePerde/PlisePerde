<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Consumer of one outbox topic. Delivery is at least once, so a handler must be safe to run twice for the same event id.
 */
interface OutboxHandler
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(string $eventId, array $payload): void;
}
