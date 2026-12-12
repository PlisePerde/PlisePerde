<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\HostedCheckoutProvider;
use App\Data\Payments\CallbackOutcome;
use App\Data\Payments\HostedCheckoutRequest;
use App\Data\Payments\HostedSession;
use App\Data\Payments\ProviderCharge;
use App\Exceptions\Payments\ProviderException;
use App\Services\Localization\MinorUnits;
use App\Settings\PaymentSettings;
use Illuminate\Support\Facades\Http;

/**
 * PayTR iFrame API (dev.paytr.com, 2026). Step 1: POST /odeme/api/get-token with paytr_token = base64(HMAC-SHA256(merchant_id +
 * user_ip + merchant_oid + email + payment_amount + user_basket + no_installment + max_installment + currency + test_mode +
 * salt, key)); the form opens at /odeme/guvenli/{token}. Step 2: PayTR posts merchant_oid, status, total_amount and hash =
 * base64(HMAC-SHA256(merchant_oid + salt + status + total_amount, key)); the answer must be exactly "OK". Refund: POST
 * /odeme/iade with token = base64(HMAC-SHA256(merchant_id + merchant_oid + return_amount + salt, key)).
 * Amounts are integers in minor units (34.56 TL = 3456); the refund amount alone is a decimal with a dot.
 */
final readonly class PayTrCheckoutProvider implements HostedCheckoutProvider
{
    private const string TOKEN_URL = 'https://www.paytr.com/odeme/api/get-token';

    private const string FORM_URL = 'https://www.paytr.com/odeme/guvenli/';

    private const string REFUND_URL = 'https://www.paytr.com/odeme/iade';

    private const string STATUS_URL = 'https://www.paytr.com/odeme/durum-sorgu';

    private const int TIMEOUT_SECONDS = 20;

    public function __construct(private PaymentSettings $settings) {}

    public function code(): string
    {
        return 'paytr';
    }

    public function createSession(HostedCheckoutRequest $request): HostedSession
    {
        HostedLiveModeGuard::assertAllowed($this->code(), $this->settings->paytr_mode);

        $basket = base64_encode(json_encode(array_map($this->basketLine(...), $request->lines), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        $currency = $request->currencyCode === 'TRY' ? 'TL' : $request->currencyCode;
        $test = $this->settings->paytr_mode === 'live' ? '0' : '1';
        $fields = [
            'merchant_id' => (string) $this->settings->paytr_merchant_id,
            'user_ip' => $request->buyerIp,
            'merchant_oid' => $request->conversationKey,
            'email' => $request->buyerEmail,
            'payment_amount' => (string) $request->amountMinor,
            'user_basket' => $basket,
            // Installments stay off until the instalment fee display is decided (Q-64): the collected amount then always equals the order total.
            // The same switch lets HostedPayments accept the provider's surcharge, so the two always agree.
            'no_installment' => config()->boolean('payment_installments.accept_hosted_surcharge') ? '0' : '1',
            'max_installment' => '0',
            'currency' => $currency,
            'test_mode' => $test,
        ];
        $fields['paytr_token'] = $this->sign($fields['merchant_id'].$fields['user_ip'].$fields['merchant_oid'].$fields['email'].$fields['payment_amount'].$fields['user_basket'].$fields['no_installment'].$fields['max_installment'].$fields['currency'].$fields['test_mode']);
        $fields += [
            'user_name' => mb_substr($request->buyerName.' '.$request->buyerSurname, 0, 60), 'user_address' => mb_substr($request->address, 0, 400), 'user_phone' => mb_substr($request->buyerPhone, 0, 20),
            'merchant_ok_url' => $request->okUrl, 'merchant_fail_url' => $request->failUrl, 'timeout_limit' => (string) HostedPayments::SESSION_MINUTES, 'debug_on' => '0', 'lang' => $request->locale === 'tr' ? 'tr' : 'en',
        ];

        $response = Http::timeout(self::TIMEOUT_SECONDS)->asForm()->post(self::TOKEN_URL, $fields);

        if (! $response->successful() || $response->json('status') !== 'success' || ! is_string($response->json('token'))) {
            throw ProviderException::sessionRefused($this->code(), (string) $response->json('reason', 'HTTP_'.$response->status()));
        }

        return new HostedSession($this->code(), $response->json('token'), self::FORM_URL.$response->json('token'), HostedSession::KIND_IFRAME);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function resolveCallback(array $payload): ?CallbackOutcome
    {
        foreach (['merchant_oid', 'status', 'total_amount', 'hash'] as $field) {
            if (! isset($payload[$field]) || ! is_scalar($payload[$field])) {
                return null;
            }
        }

        $expected = $this->sign($payload['merchant_oid'].$this->salt().$payload['status'].$payload['total_amount'], false);

        if (! hash_equals($expected, (string) $payload['hash'])) {
            return null;
        }

        // The notification names its currency and, for test payments, test_mode = 1; a result of the other mode never matches.
        $currency = isset($payload['currency']) && is_string($payload['currency']) ? $this->isoCurrency($payload['currency']) : null;
        $mode = isset($payload['test_mode']) ? (((string) $payload['test_mode']) === '1' ? 'test' : 'live') : $this->mode();

        return new CallbackOutcome($this->code(), (string) $payload['merchant_oid'], $payload['status'] === 'success', (int) $payload['total_amount'], (string) $payload['merchant_oid'], isset($payload['failed_reason_msg']) ? (string) $payload['failed_reason_msg'] : null, $currency, $this->scopeOf($mode));
    }

    public function scope(): string
    {
        return $this->scopeOf($this->mode());
    }

    /**
     * Status inquiry (dev.paytr.com/durum-sorgu): POST merchant_id, merchant_oid and paytr_token =
     * base64(HMAC-SHA256(merchant_id + merchant_oid + salt, key)). Only a successful payment is a result; any other answer
     * (not paid, unknown order, refused request) leaves the attempt unresolved; a server error throws, so it is never counted as "not found".
     */
    public function lookup(string $conversationKey): ?CallbackOutcome
    {
        HostedLiveModeGuard::assertAllowed($this->code(), $this->settings->paytr_mode);

        $merchantId = (string) $this->settings->paytr_merchant_id;
        $response = Http::timeout(self::TIMEOUT_SECONDS)->asForm()->post(self::STATUS_URL, [
            'merchant_id' => $merchantId, 'merchant_oid' => $conversationKey, 'paytr_token' => $this->sign($merchantId.$conversationKey),
        ]);
        $total = $response->json('payment_total');

        // A server error is "could not ask", not "no such payment": the reconciler keeps the attempt open and asks again.
        if ($response->serverError()) {
            throw ProviderException::lookupUnavailable($this->code(), $response->status());
        }

        if (! $response->successful() || $response->json('status') !== 'success' || ! is_numeric($total)) {
            return null;
        }

        $currency = is_string($response->json('currency')) ? $this->isoCurrency($response->json('currency')) : null;

        return new CallbackOutcome($this->code(), $conversationKey, true, MinorUnits::parse((string) $total), $conversationKey, null, $currency, $this->scope());
    }

    /**
     * PayTR documents no repeat key for refunds (reference_no is only stored), so a lost answer is never sent again by itself.
     */
    public function repeatsRefundsSafely(): bool
    {
        return false;
    }

    private function mode(): string
    {
        return $this->settings->paytr_mode === 'live' ? 'live' : 'test';
    }

    private function scopeOf(string $mode): string
    {
        return $this->code().':'.$mode.':'.mb_substr((string) $this->settings->paytr_merchant_id, 0, 40);
    }

    private function isoCurrency(string $currency): string
    {
        return $currency === 'TL' ? 'TRY' : $currency;
    }

    public function refund(string $providerPaymentId, int $amountMinor, string $currencyCode, string $conversationKey): ProviderCharge
    {
        HostedLiveModeGuard::assertAllowed($this->code(), $this->settings->paytr_mode);

        $merchantId = (string) $this->settings->paytr_merchant_id;
        $amount = $this->decimal($amountMinor);
        $response = Http::timeout(self::TIMEOUT_SECONDS)->asForm()->post(self::REFUND_URL, [
            'merchant_id' => $merchantId, 'merchant_oid' => $providerPaymentId, 'return_amount' => $amount,
            'paytr_token' => $this->sign($merchantId.$providerPaymentId.$amount),
            'reference_no' => mb_substr(preg_replace('/[^A-Za-z0-9]/', '', $conversationKey) ?? '', 0, 64),
        ]);

        $status = $response->json('status');

        return new ProviderCharge($providerPaymentId, $status === 'success' ? ProviderCharge::REFUNDED : ($response->successful() && $status !== null ? ProviderCharge::FAILED : ProviderCharge::UNKNOWN), $amountMinor, $currencyCode, $status === 'success' ? null : (string) $response->json('err_msg', 'HTTP_'.$response->status()));
    }

    /**
     * HMAC-SHA256 over the text plus the store salt, keyed with the store key, base64 (the documented token).
     */
    private function sign(string $text, bool $withSalt = true): string
    {
        return base64_encode(hash_hmac('sha256', $withSalt ? $text.$this->salt() : $text, (string) $this->settings->paytr_merchant_key, true));
    }

    private function salt(): string
    {
        return (string) $this->settings->paytr_merchant_salt;
    }

    /**
     * One basket row: the unit price when the line total divides evenly, otherwise the whole line as one piece, so the rows always add up to the amount (ADR-0120).
     *
     * @param  array{name: string, amount_minor: int, quantity: int}  $line
     * @return array{0: string, 1: string, 2: int}
     */
    private function basketLine(array $line): array
    {
        $quantity = max(1, $line['quantity']);

        if ($line['amount_minor'] % $quantity === 0) {
            return [$line['name'], $this->decimal(intdiv($line['amount_minor'], $quantity)), $quantity];
        }

        return [$line['name'].' x'.$quantity, $this->decimal($line['amount_minor']), 1];
    }

    private function decimal(int $minor): string
    {
        return MinorUnits::format($minor);
    }
}
