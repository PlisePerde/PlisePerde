<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\HostedCheckoutProvider;
use App\Data\Payments\CallbackOutcome;
use App\Data\Payments\HostedCheckoutRequest;
use App\Data\Payments\HostedSession;
use App\Data\Payments\InstallmentOption;
use App\Data\Payments\ProviderCharge;
use App\Exceptions\Payments\ProviderException;
use App\Services\Localization\MinorUnits;
use App\Services\Localization\ScaledDecimal;
use App\Settings\PaymentSettings;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * iyzico Checkout Form (docs.iyzico.com, 2026). Every call is signed: Authorization "IYZWSv2 " + base64("apiKey:K&randomKey:R&
 * signature:S") with S = hex HMAC-SHA256(R + uriPath + body, secretKey). Initialize POST /payment/iyzipos/checkoutform/initialize/
 * auth/ecom returns a token and a hosted page URL; iyzico then posts only a token to our callback, and the result is read back
 * with POST /payment/iyzipos/checkoutform/auth/ecom/detail (so the callback body itself is never trusted). Refund: POST
 * /v2/payment/refund {paymentId, price, currency, ip, conversationId}.
 * iyzico takes prices as decimal text; it is made from minor units at this boundary only (no float, ADR-0120).
 */
final readonly class IyzicoCheckoutProvider implements HostedCheckoutProvider
{
    private const string LIVE = 'https://api.iyzipay.com';

    private const string SANDBOX = 'https://sandbox-api.iyzipay.com';

    private const string INITIALIZE = '/payment/iyzipos/checkoutform/initialize/auth/ecom';

    private const string DETAIL = '/payment/iyzipos/checkoutform/auth/ecom/detail';

    private const string REFUND = '/v2/payment/refund';

    private const string PAYMENT_DETAIL = '/payment/detail';

    private const string INSTALLMENT = '/payment/iyzipos/installment';

    private const int BIN_LENGTH = 6;

    private const int TIMEOUT_SECONDS = 20;

    public function __construct(private PaymentSettings $settings) {}

    public function code(): string
    {
        return 'iyzico';
    }

    public function createSession(HostedCheckoutRequest $request): HostedSession
    {
        $price = $this->decimal($request->amountMinor);
        $body = [
            'locale' => $request->locale === 'tr' ? 'tr' : 'en',
            'conversationId' => $request->conversationKey,
            'price' => $price, 'paidPrice' => $price, 'currency' => $request->currencyCode,
            'basketId' => $request->conversationKey, 'paymentGroup' => 'PRODUCT', 'callbackUrl' => $request->callbackUrl,
            'buyer' => ['id' => $request->conversationKey, 'name' => $request->buyerName, 'surname' => $request->buyerSurname, 'identityNumber' => config()->string('payments.iyzico.identity_number_placeholder'), 'email' => $request->buyerEmail, 'gsmNumber' => $request->buyerPhone, 'registrationAddress' => $request->address, 'city' => $request->city, 'country' => $request->country, 'zipCode' => $request->zipCode, 'ip' => $request->buyerIp],
            'shippingAddress' => ['address' => $request->address, 'zipCode' => $request->zipCode, 'contactName' => $request->buyerName.' '.$request->buyerSurname, 'city' => $request->city, 'country' => $request->country],
            'billingAddress' => ['address' => $request->address, 'zipCode' => $request->zipCode, 'contactName' => $request->buyerName.' '.$request->buyerSurname, 'city' => $request->city, 'country' => $request->country],
            'basketItems' => array_map(fn (array $line): array => ['id' => $line['id'], 'price' => $this->decimal($line['amount_minor']), 'name' => $line['name'], 'category1' => config()->string('payments.iyzico.basket_category'), 'itemType' => 'PHYSICAL'], $request->lines),
        ];

        // The same switch as PayTR's: while a surcharge is not accepted, only the single payment is offered, so the collected
        // amount equals the order total (owner decision, ADR-0204).
        if (! config()->boolean('payment_installments.accept_hosted_surcharge')) {
            $body['enabledInstallments'] = [1];
        }

        $response = $this->call(self::INITIALIZE, $body);

        if ($response->json('status') !== 'success' || ! is_string($response->json('token')) || ! is_string($response->json('paymentPageUrl'))) {
            throw ProviderException::sessionRefused($this->code(), (string) $response->json('errorMessage', 'HTTP_'.$response->status()));
        }

        return new HostedSession($this->code(), $response->json('token'), $response->json('paymentPageUrl'), HostedSession::KIND_REDIRECT);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function resolveCallback(array $payload): ?CallbackOutcome
    {
        $token = $payload['token'] ?? null;

        if (! is_string($token) || $token === '' || strlen($token) > 128) {
            return null;
        }

        $response = $this->call(self::DETAIL, ['locale' => 'tr', 'conversationId' => (string) Str::uuid(), 'token' => $token]);

        if ($response->json('status') !== 'success' || ! is_string($response->json('conversationId')) || $response->json('conversationId') === '') {
            return null;
        }

        $paid = $response->json('paymentStatus') === 'SUCCESS';

        return new CallbackOutcome($this->code(), $response->json('conversationId'), $paid, $this->minor($response->json('paidPrice')), $paid ? (string) $response->json('paymentId') : null, $paid ? null : (string) $response->json('errorMessage', (string) $response->json('paymentStatus')), $this->currencyOf($response), $this->scope());
    }

    public function scope(): string
    {
        // The API key identifies the account; only a short digest of it is stored.
        return $this->code().':'.($this->settings->iyzico_mode === 'live' ? 'live' : 'test').':'.substr(hash('sha256', (string) $this->settings->iyzico_api_key), 0, 12);
    }

    /**
     * Payment detail by our conversation id (docs.iyzico.com/en/advanced/retrieve-payment). SUCCESS and FAILURE are results; the
     * 3D Secure intermediate states and a refused query leave the attempt unresolved.
     */
    public function lookup(string $conversationKey): ?CallbackOutcome
    {
        $response = $this->call(self::PAYMENT_DETAIL, ['locale' => 'tr', 'paymentConversationId' => $conversationKey]);
        $status = $response->json('paymentStatus');

        if ($response->json('status') !== 'success' || ! in_array($status, ['SUCCESS', 'FAILURE'], true)) {
            return null;
        }

        $paid = $status === 'SUCCESS';

        return new CallbackOutcome($this->code(), $conversationKey, $paid, $this->minor($response->json('paidPrice')), $paid ? (string) $response->json('paymentId') : null, $paid ? null : (string) $response->json('errorMessage', (string) $status), $this->currencyOf($response), $this->scope());
    }

    /**
     * iyzico's refund call carries no idempotency key, so a lost answer is never sent again by itself.
     */
    public function repeatsRefundsSafely(): bool
    {
        return false;
    }

    private function currencyOf(Response $response): ?string
    {
        $currency = $response->json('currency');

        return is_string($currency) && $currency !== '' ? $currency : null;
    }

    public function refund(string $providerPaymentId, int $amountMinor, string $currencyCode, string $conversationKey): ProviderCharge
    {
        $response = $this->call(self::REFUND, ['locale' => 'tr', 'conversationId' => $conversationKey, 'paymentId' => $providerPaymentId, 'price' => $this->decimal($amountMinor), 'currency' => $currencyCode, 'ip' => request()->ip() ?? '127.0.0.1']);
        $status = $response->json('status');

        return new ProviderCharge($providerPaymentId, $status === 'success' ? ProviderCharge::REFUNDED : ($response->successful() && $status !== null ? ProviderCharge::FAILED : ProviderCharge::UNKNOWN), $amountMinor, $currencyCode, $status === 'success' ? null : (string) $response->json('errorCode', 'HTTP_'.$response->status()));
    }

    /**
     * The instalment choices iyzico offers for the card's first six digits and the amount (ODM-22). Nothing is computed here:
     * the instalment amount and total are iyzico's figures. A refused or unreadable answer gives no choices.
     *
     * @return list<InstallmentOption>
     */
    public function installmentOptions(string $bin, int $amountMinor): array
    {
        if (preg_match('/^\d{'.self::BIN_LENGTH.'}$/', $bin) !== 1) {
            return [];
        }

        $response = $this->call(self::INSTALLMENT, ['locale' => 'tr', 'conversationId' => (string) Str::uuid(), 'binNumber' => $bin, 'price' => $this->decimal($amountMinor)]);

        if ($response->json('status') !== 'success') {
            return [];
        }

        $options = [];

        foreach ((array) $response->json('installmentDetails.0.installmentPrices', []) as $price) {
            if (is_array($price) && isset($price['installmentNumber'])) {
                $options[] = new InstallmentOption((int) $price['installmentNumber'], $this->minor($price['installmentPrice'] ?? null), $this->minor($price['totalPrice'] ?? null));
            }
        }

        return $options;
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function call(string $path, array $body): Response
    {
        HostedLiveModeGuard::assertAllowed($this->code(), $this->settings->iyzico_mode);

        $json = json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
        $random = round(microtime(true) * 1000).random_int(100000, 999999);
        $signature = hash_hmac('sha256', $random.$path.$json, (string) $this->settings->iyzico_secret_key);
        $authorization = 'IYZWSv2 '.base64_encode('apiKey:'.$this->settings->iyzico_api_key.'&randomKey:'.$random.'&signature:'.$signature);

        return Http::timeout(self::TIMEOUT_SECONDS)->withHeaders(['Authorization' => $authorization, 'x-iyzi-rnd' => $random])
            ->withBody($json, 'application/json')->acceptJson()->post($this->base().$path);
    }

    private function base(): string
    {
        return $this->settings->iyzico_mode === 'live' ? self::LIVE : self::SANDBOX;
    }

    /**
     * Minor units to the decimal text iyzico expects (it takes prices as strings): 8990 -> "89.9", 10000 -> "100.0". No float is involved.
     */
    private function decimal(int $minor): string
    {
        $text = rtrim(MinorUnits::format($minor), '0');

        return str_ends_with($text, '.') ? $text.'0' : $text;
    }

    /**
     * iyzico answers with a number or a numeric text; it becomes minor units by exact decimal arithmetic (half up), never a float product.
     */
    private function minor(mixed $price): int
    {
        if (! is_int($price) && ! is_float($price) && (! is_string($price) || ! is_numeric($price))) {
            return 0;
        }

        $text = ScaledDecimal::text($price);

        return str_starts_with($text, '-') ? 0 : ScaledDecimal::parse($text, 2) ?? 0;
    }
}
