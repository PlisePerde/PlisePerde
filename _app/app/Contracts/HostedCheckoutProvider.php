<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Payments\CallbackOutcome;
use App\Data\Payments\HostedCheckoutRequest;
use App\Data\Payments\HostedSession;
use App\Data\Payments\ProviderCharge;

/**
 * A card provider whose payment form is hosted by the provider (iyzico checkout form, PayTR iFrame). The shop only creates the
 * session, trusts a verified callback, and asks for refunds; calls happen outside database transactions (SPY-03).
 */
interface HostedCheckoutProvider
{
    public function code(): string;

    /**
     * The provider account and mode (`test` or `live`) attempts are opened in (ODM-04), e.g. `paytr:test:123456`.
     */
    public function scope(): string;

    /**
     * Asks the provider what happened to the payment of our reference (ODM-10, ODM-17); null when it has no result for it yet.
     */
    public function lookup(string $conversationKey): ?CallbackOutcome;

    /**
     * Whether asking again for the same refund can never move the money twice. A refund whose answer was lost is only sent again
     * automatically when this is true; otherwise it waits for an operator (SPY-04).
     */
    public function repeatsRefundsSafely(): bool;

    public function createSession(HostedCheckoutRequest $request): HostedSession;

    /**
     * Verifies a provider notification and returns the outcome; null when it cannot be verified (forged, unreadable or unknown).
     *
     * @param  array<string, mixed>  $payload
     */
    public function resolveCallback(array $payload): ?CallbackOutcome;

    /**
     * @param  string  $providerPaymentId  the provider's own payment reference (PayTR: our merchant_oid)
     */
    public function refund(string $providerPaymentId, int $amountMinor, string $currencyCode, string $conversationKey): ProviderCharge;
}
