<?php

declare(strict_types=1);

namespace App\Data\Messaging;

use Carbon\CarbonImmutable;

/**
 * A delivery report whose signature the driver has verified. `status` is already one of the `message_logs` statuses:
 * `delivered`, `failed` or `bounced`.
 */
final readonly class SmsDeliveryReport
{
    public function __construct(
        public string $eventKey,
        public string $messageId,
        public string $status,
        public CarbonImmutable $occurredAt,
    ) {}
}
