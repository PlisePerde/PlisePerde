<?php

declare(strict_types=1);

namespace App\Data\Messaging;

use Carbon\CarbonImmutable;

/**
 * A message status the provider pushed. `status` is already a `message_logs` status: sent, delivered, opened (read) or failed.
 */
final readonly class WhatsAppStatusReport
{
    public function __construct(
        public string $eventKey,
        public string $messageId,
        public string $status,
        public CarbonImmutable $occurredAt,
        public ?string $errorCode = null,
    ) {}
}
