<?php

declare(strict_types=1);

namespace App\Data\Messaging;

use Carbon\CarbonImmutable;

/**
 * One verified bounce or complaint notification from the mail service. `type` is `hard_bounce` or `complaint`.
 */
final readonly class EmailFeedbackEvent
{
    public function __construct(
        public string $eventKey,
        public string $type,
        public string $email,
        public ?string $messageId,
        public CarbonImmutable $occurredAt,
    ) {}
}
