<?php

declare(strict_types=1);

namespace App\Data\Payments;

/**
 * A provider notification whose signature has been verified by the driver. The payload is already stripped of card data (SPY-12).
 */
final readonly class WebhookEvent
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $deduplicationKey,
        public string $type,
        public string $conversationKey,
        public ProviderCharge $charge,
        public array $payload,
    ) {}
}
