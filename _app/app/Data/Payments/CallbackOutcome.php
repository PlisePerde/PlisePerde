<?php

declare(strict_types=1);

namespace App\Data\Payments;

/**
 * The verified result of a provider's notification (or status lookup) for one payment attempt. `currencyCode` is what the provider
 * says it collected and `providerScope` the account and test/live mode the result belongs to; either is checked against the
 * attempt when the provider reports it (ODM-14).
 */
final readonly class CallbackOutcome
{
    public function __construct(
        public string $provider,
        public string $conversationKey,
        public bool $paid,
        public int $amountMinor,
        public ?string $providerPaymentId = null,
        public ?string $reason = null,
        public ?string $currencyCode = null,
        public ?string $providerScope = null,
    ) {}
}
