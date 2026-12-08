<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Payments\ProviderCharge;
use App\Data\Payments\WebhookEvent;

/**
 * One card payment provider. Drivers are called outside database transactions and always with an idempotency key (SPY-03).
 */
interface PaymentProvider
{
    public function code(): string;

    public function scope(): string;

    public function startPayment(string $conversationKey, int $amountMinor, string $currencyCode, string $idempotencyKey): ProviderCharge;

    public function fetchPayment(string $providerPaymentId): ProviderCharge;

    /**
     * Looks a charge up by our own reference; used to resolve results that never reached us (SPY-04).
     */
    public function findByConversation(string $conversationKey): ?ProviderCharge;

    public function refundPayment(string $providerPaymentId, int $amountMinor, string $idempotencyKey): ProviderCharge;

    /**
     * Cancels a charge that is authorised but not yet settled, so the buyer is never debited; the same idempotency key must return
     * the same result. Once a charge is settled the provider answers `failed` and the caller refunds instead.
     */
    public function voidPayment(string $providerPaymentId, string $idempotencyKey): ProviderCharge;

    /**
     * Verifies the signature over the raw body and returns the event, or null when the signature is invalid or the body unreadable (SPY-07).
     */
    public function parseWebhook(string $rawBody, string $signature): ?WebhookEvent;
}
