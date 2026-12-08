<?php

declare(strict_types=1);

namespace App\Data\Payments;

/**
 * Everything a hosted card form needs. Amounts are minor units; lines add up to the total. No card data is ever part of it (SPT-28).
 */
final readonly class HostedCheckoutRequest
{
    /**
     * @param  list<array{id: string, name: string, amount_minor: int, quantity: int}>  $lines  amount_minor is the line total
     */
    public function __construct(
        public string $conversationKey,
        public int $amountMinor,
        public string $currencyCode,
        public string $buyerEmail,
        public string $buyerName,
        public string $buyerSurname,
        public string $buyerPhone,
        public string $buyerIp,
        public string $address,
        public string $city,
        public string $country,
        public string $zipCode,
        public array $lines,
        public string $okUrl,
        public string $failUrl,
        public string $callbackUrl,
        public string $locale,
    ) {}
}
