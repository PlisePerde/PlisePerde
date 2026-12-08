<?php

declare(strict_types=1);

namespace App\Data\Payments;

/**
 * What a provider reports about one charge. It never carries card data (MSF-41).
 */
final readonly class ProviderCharge
{
    /** The provider-side statuses of a charge; every driver reports one of them, so none spells them out. */
    public const string CAPTURED = 'captured';

    public const string FAILED = 'failed';

    public const string UNKNOWN = 'unknown';

    public const string REFUNDED = 'refunded';

    public const string VOIDED = 'voided';

    public function __construct(
        public string $providerPaymentId,
        public string $status,
        public int $amountMinor,
        public string $currencyCode,
        public ?string $failureCode = null,
    ) {}

    public function isCaptured(): bool
    {
        return $this->status === self::CAPTURED;
    }
}
