<?php

declare(strict_types=1);

namespace App\Data\Messaging;

/**
 * Outcome of handing a WhatsApp message to the provider. "accepted" means taken by the provider, not yet delivered.
 */
final readonly class WhatsAppResult
{
    public function __construct(
        public bool $accepted,
        public ?string $messageId = null,
        public ?string $errorCode = null,
        public bool $retryable = false,
    ) {}
}
