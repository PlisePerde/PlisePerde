<?php

declare(strict_types=1);

namespace App\Data\Messaging;

/**
 * Outcome of handing one permission event to the İYS. A retryable failure (timeout, service down) is tried again later;
 * a final one (unknown brand, invalid number) is not.
 */
final readonly class IysResult
{
    public function __construct(
        public bool $accepted,
        public ?string $reference = null,
        public ?string $errorCode = null,
        public bool $retryable = false,
    ) {}
}
