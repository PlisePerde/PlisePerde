<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\PaymentProvider;
use App\Data\Payments\ProviderCharge;
use App\Data\Payments\WebhookEvent;
use App\Services\Regions\BaseCurrency;

/**
 * In-memory provider for local work and tests: no network, deterministic outcomes (TDA-07, TST-07).
 */
final class FakePaymentProvider implements PaymentProvider
{
    /** @var array<string, ProviderCharge> */
    private array $charges = [];

    /** @var array<string, string> */
    private array $byConversation = [];

    public bool $declines = false;

    /** Simulates a lost response: the charge exists at the provider but the caller is told `unknown`. */
    public bool $losesResponse = false;

    /** Simulates a lost refund answer: the caller is told `unknown` until the flag is cleared. */
    public bool $losesRefundResponse = false;

    /** Route code of this driver; it exists outside production only. */
    public const string CODE = 'fake';

    public function code(): string
    {
        return self::CODE;
    }

    public function scope(): string
    {
        return 'fake:local:test';
    }

    public function startPayment(string $conversationKey, int $amountMinor, string $currencyCode, string $idempotencyKey): ProviderCharge
    {
        $id = 'fake_'.substr(hash('sha256', $idempotencyKey), 0, 24);

        $charge = $this->charges[$id] ??= new ProviderCharge($id, $this->declines ? ProviderCharge::FAILED : ProviderCharge::CAPTURED, $amountMinor, $currencyCode, $this->declines ? 'declined' : null);
        $this->byConversation[$conversationKey] = $id;

        return $this->losesResponse ? new ProviderCharge($id, ProviderCharge::UNKNOWN, $amountMinor, $currencyCode) : $charge;
    }

    public function findByConversation(string $conversationKey): ?ProviderCharge
    {
        return isset($this->byConversation[$conversationKey]) ? $this->charges[$this->byConversation[$conversationKey]] : null;
    }

    public function fetchPayment(string $providerPaymentId): ProviderCharge
    {
        return $this->charges[$providerPaymentId] ?? new ProviderCharge($providerPaymentId, ProviderCharge::UNKNOWN, 0, app(BaseCurrency::class)->code());
    }

    public function refundPayment(string $providerPaymentId, int $amountMinor, string $idempotencyKey): ProviderCharge
    {
        $id = 'fake_refund_'.substr(hash('sha256', $idempotencyKey), 0, 20);

        if ($this->losesRefundResponse) {
            return new ProviderCharge($id, ProviderCharge::UNKNOWN, $amountMinor, $this->charges[$providerPaymentId]->currencyCode ?? app(BaseCurrency::class)->code());
        }

        return new ProviderCharge($id, $this->declines ? ProviderCharge::FAILED : ProviderCharge::REFUNDED, $amountMinor, $this->charges[$providerPaymentId]->currencyCode ?? app(BaseCurrency::class)->code(), $this->declines ? 'declined' : null);
    }

    public function voidPayment(string $providerPaymentId, string $idempotencyKey): ProviderCharge
    {
        $charge = $this->charges[$providerPaymentId] ?? null;

        if ($charge === null || ! $charge->isCaptured()) {
            return new ProviderCharge($providerPaymentId, ProviderCharge::FAILED, $charge->amountMinor ?? 0, $charge->currencyCode ?? app(BaseCurrency::class)->code(), 'not_voidable');
        }

        return $this->charges[$providerPaymentId] = new ProviderCharge($providerPaymentId, ProviderCharge::VOIDED, $charge->amountMinor, $charge->currencyCode);
    }

    public function sign(string $rawBody): string
    {
        return hash_hmac('sha256', $rawBody, config()->string('app.key'));
    }

    public function parseWebhook(string $rawBody, string $signature): ?WebhookEvent
    {
        if (! hash_equals($this->sign($rawBody), $signature)) {
            return null;
        }

        $data = json_decode($rawBody, true);

        if (! is_array($data) || ! isset($data['event_id'], $data['conversation_key'], $data['payment_id'], $data['status'], $data['amount_minor'], $data['currency'])) {
            return null;
        }

        return new WebhookEvent(
            (string) $data['event_id'],
            'payment.'.$data['status'],
            (string) $data['conversation_key'],
            new ProviderCharge((string) $data['payment_id'], (string) $data['status'], (int) $data['amount_minor'], (string) $data['currency']),
            ['event_id' => $data['event_id'], 'status' => $data['status']],
        );
    }
}
