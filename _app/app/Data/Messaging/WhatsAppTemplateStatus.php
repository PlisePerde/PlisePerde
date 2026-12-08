<?php

declare(strict_types=1);

namespace App\Data\Messaging;

use Carbon\CarbonImmutable;

/**
 * The approval state of one template in one language, as the provider reports it. `status` is already a stored status; `occurredAt` is the provider's event time (webhook only), which keeps a redelivered event one event.
 */
final readonly class WhatsAppTemplateStatus
{
    public function __construct(
        public string $name,
        public string $providerLanguage,
        public string $status,
        public ?string $reason = null,
        public ?CarbonImmutable $occurredAt = null,
    ) {}
}
