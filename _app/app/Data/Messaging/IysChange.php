<?php

declare(strict_types=1);

namespace App\Data\Messaging;

use DateTimeImmutable;

/**
 * One permission change made at the İYS (web, mobile app, rejection SMS) that the shop has to take over (IYS-13).
 */
final readonly class IysChange
{
    public function __construct(
        public string $recipientKey,
        public string $channel,
        public string $action,
        public DateTimeImmutable $occurredAt,
        public string $reference,
    ) {}
}
