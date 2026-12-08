<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\HostedCheckoutProvider;
use App\Data\Payments\CallbackOutcome;
use App\Data\Payments\HostedCheckoutRequest;
use App\Data\Payments\HostedSession;
use App\Data\Payments\ProviderCharge;
use App\Exceptions\Payments\ProviderException;

/**
 * Hosted card form without a network, for local work and tests. A callback is "signed" with a plain hash of its fields so the
 * verification path (forged payload -> rejected) is exercised too.
 */
final class FakeHostedCheckoutProvider implements HostedCheckoutProvider
{
    /** @var list<HostedCheckoutRequest> */
    public array $requests = [];

    public bool $refusesSessions = false;

    /** Whether asking again for the same refund is safe, as a real provider with a repeat key would say. */
    public bool $repeatsRefunds = true;

    public int $refundCalls = 0;

    /** Answer of the next refunds: `refunded`, `failed` or `unknown` (a lost answer). */
    public string $refundStatus = 'refunded';

    /** Route code of this driver; it exists outside production only. */
    public const string CODE = 'fakehosted';

    public function code(): string
    {
        return self::CODE;
    }

    /** @var array<string, CallbackOutcome> what lookup() answers, by conversation key */
    public array $results = [];

    public function scope(): string
    {
        return self::CODE.':test';
    }

    public function lookup(string $conversationKey): ?CallbackOutcome
    {
        return $this->results[$conversationKey] ?? null;
    }

    public function repeatsRefundsSafely(): bool
    {
        return $this->repeatsRefunds;
    }

    public function createSession(HostedCheckoutRequest $request): HostedSession
    {
        if ($this->refusesSessions) {
            throw ProviderException::sessionRefused($this->code(), 'refused');
        }

        $this->requests[] = $request;

        return new HostedSession($this->code(), 'fake-token-'.$request->conversationKey, 'https://pay.example.test/form/'.$request->conversationKey, HostedSession::KIND_IFRAME);
    }

    public static function sign(string $conversationKey, string $status, int $amountMinor): string
    {
        return hash_hmac('sha256', self::CODE.'|'.$conversationKey.'|'.$status.'|'.$amountMinor, config()->string('app.key'));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function resolveCallback(array $payload): ?CallbackOutcome
    {
        $key = (string) ($payload['conversation'] ?? '');
        $status = (string) ($payload['status'] ?? '');
        $amount = (int) ($payload['amount'] ?? 0);

        if ($key === '' || ! hash_equals(self::sign($key, $status, $amount), (string) ($payload['sig'] ?? ''))) {
            return null;
        }

        $currency = isset($payload['currency']) ? (string) $payload['currency'] : null;

        return new CallbackOutcome($this->code(), $key, $status === 'success', $amount, $status === 'success' ? 'fh_'.$key : null, $status === 'success' ? null : 'declined', $currency, $this->scope());
    }

    public function refund(string $providerPaymentId, int $amountMinor, string $currencyCode, string $conversationKey): ProviderCharge
    {
        $this->refundCalls++;

        return new ProviderCharge($providerPaymentId, $this->refundStatus, $amountMinor, $currencyCode, $this->refundStatus === ProviderCharge::FAILED ? 'declined' : null);
    }
}
