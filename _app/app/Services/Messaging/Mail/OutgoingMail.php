<?php

declare(strict_types=1);

namespace App\Services\Messaging\Mail;

/**
 * What the shop knows about one message on its way out: which template it is, in which language and for whom. The
 * transport only sees the finished message, so a failed delivery is recorded from this.
 */
final readonly class OutgoingMail
{
    public function __construct(
        public ?string $templateKey,
        public string $purpose,
        public string $locale,
        public ?string $recipient,
        public ?string $dedupKey,
        public bool $loggedElsewhere,
        public bool $isTest,
        public ?string $orderPublicId = null,
    ) {}
}
