<?php

declare(strict_types=1);

namespace App\Data\Messaging;

/**
 * Outcome of handing a push to the service. `tokenInvalid` means the phone no longer takes notifications (app removed, token
 * replaced): the device is switched off and the push is never retried.
 */
final readonly class PushResult
{
    public function __construct(
        public bool $accepted,
        public ?string $messageId = null,
        public ?string $errorCode = null,
        public bool $retryable = false,
        public bool $tokenInvalid = false,
    ) {}
}
