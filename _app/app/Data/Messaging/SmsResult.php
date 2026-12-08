<?php

declare(strict_types=1);

namespace App\Data\Messaging;

/**
 * Outcome of handing an SMS to the carrier. "accepted" means queued at the carrier, not yet delivered (delivery arrives in the report).
 */
final readonly class SmsResult
{
    public function __construct(
        public bool $accepted,
        public ?string $jobId = null,
        public ?string $errorCode = null,
        public bool $retryable = false,
    ) {}
}
