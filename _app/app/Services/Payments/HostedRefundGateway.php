<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\HostedCheckoutProvider;
use App\Contracts\PaymentProvider;
use App\Data\Payments\ProviderCharge;
use App\Data\Payments\WebhookEvent;
use App\Exceptions\Payments\ProviderException;
use Illuminate\Support\Facades\DB;

/**
 * Lets the refund path (RefundService, RefundSettlement, the panel's card refunds, the unknown-refund reconciler) talk to a
 * provider-hosted driver (PayTR, iyzico) through the one PaymentProvider contract. Only refunding is bridged: a hosted payment is
 * started and confirmed by the hosted form and its verified notification, never through this class.
 *
 * The hosted driver needs the currency, which the contract's refund call does not carry; it is read from the payment attempt the
 * provider's payment id belongs to. The returned id is unique per refund (payment id + idempotency key), because the effect table
 * keeps one row per provider id and a payment may be refunded in several parts.
 */
final readonly class HostedRefundGateway implements PaymentProvider
{
    public function __construct(private HostedCheckoutProvider $hosted) {}

    public function code(): string
    {
        return $this->hosted->code();
    }

    public function scope(): string
    {
        return $this->hosted->scope();
    }

    public function repeatsRefundsSafely(): bool
    {
        return $this->hosted->repeatsRefundsSafely();
    }

    public function refundPayment(string $providerPaymentId, int $amountMinor, string $idempotencyKey): ProviderCharge
    {
        $refundId = $providerPaymentId.':'.$idempotencyKey;
        $currency = DB::table('payment_attempts')->where('provider', $this->code())->where('provider_payment_id', $providerPaymentId)->value('currency_code');

        if (! is_string($currency)) {
            return new ProviderCharge($refundId, ProviderCharge::FAILED, $amountMinor, '', 'unknown_payment');
        }

        $charge = $this->hosted->refund($providerPaymentId, $amountMinor, $currency, $idempotencyKey);

        return new ProviderCharge($refundId, $charge->status, $charge->amountMinor, $charge->currencyCode, $charge->failureCode);
    }

    public function startPayment(string $conversationKey, int $amountMinor, string $currencyCode, string $idempotencyKey): ProviderCharge
    {
        throw ProviderException::notBridged($this->code(), 'startPayment');
    }

    public function fetchPayment(string $providerPaymentId): ProviderCharge
    {
        throw ProviderException::notBridged($this->code(), 'fetchPayment');
    }

    public function findByConversation(string $conversationKey): ?ProviderCharge
    {
        throw ProviderException::notBridged($this->code(), 'findByConversation');
    }

    public function voidPayment(string $providerPaymentId, string $idempotencyKey): ProviderCharge
    {
        throw ProviderException::notBridged($this->code(), 'voidPayment');
    }

    public function parseWebhook(string $rawBody, string $signature): ?WebhookEvent
    {
        throw ProviderException::notBridged($this->code(), 'parseWebhook');
    }
}
