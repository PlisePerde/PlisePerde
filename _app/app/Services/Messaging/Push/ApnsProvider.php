<?php

declare(strict_types=1);

namespace App\Services\Messaging\Push;

use App\Contracts\PushProvider;
use App\Data\Messaging\PushMessage;
use App\Data\Messaging\PushResult;
use App\Enums\AppPushEnvironment;
use App\Models\AppDevice;
use App\Settings\MessagingSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Apple Push Notification service over HTTP/2 with a provider token (ES256 JWT signed by the team's .p8 key). The token is
 * valid for an hour and Apple wants it renewed no sooner than every 20 minutes, so one is cached for 40.
 */
final readonly class ApnsProvider implements PushProvider
{
    private const string LIVE = 'https://api.push.apple.com';

    private const string SANDBOX = 'https://api.sandbox.push.apple.com';

    private const string TOKEN_CACHE_KEY = 'apns.provider-token';

    private const int TOKEN_MINUTES = 40;

    /** Apple answers these when the phone no longer takes notifications for this app. */
    private const array INVALID_TOKEN_REASONS = ['BadDeviceToken', 'Unregistered', 'DeviceTokenNotForTopic'];

    public function __construct(private MessagingSettings $settings) {}

    public function code(): string
    {
        return 'apns';
    }

    public function isConfigured(): bool
    {
        return filled($this->settings->apns_team_id) && filled($this->settings->apns_key_id) && filled($this->settings->apns_bundle_id) && filled($this->settings->apns_private_key);
    }

    public function send(AppDevice $device, PushMessage $message, string $reference): PushResult
    {
        $host = $device->environment === AppPushEnvironment::Sandbox ? self::SANDBOX : self::LIVE;
        $payload = ['aps' => ['alert' => ['title' => $message->title, 'body' => $message->body], 'sound' => 'default']];

        if ($message->url !== null) {
            $payload['url'] = $message->url;
        }

        try {
            $response = Http::withOptions(['version' => 2.0])
                ->withToken($this->providerToken(), 'bearer')
                ->withHeaders(['apns-topic' => (string) $this->settings->apns_bundle_id, 'apns-push-type' => 'alert', 'apns-priority' => '10', 'apns-id' => Str::uuid()->toString()])
                ->timeout(config()->integer('app_shell.apns_timeout_seconds'))
                ->asJson()
                ->post($host.'/3/device/'.$device->token, $payload);
        } catch (ConnectionException) {
            return new PushResult(false, errorCode: 'connection', retryable: true);
        }

        if ($response->successful()) {
            return new PushResult(true, messageId: $response->header('apns-id') ?: $reference);
        }

        $reason = (string) ($response->json('reason') ?? 'http_'.$response->status());

        if (in_array($reason, self::INVALID_TOKEN_REASONS, true) || $response->status() === 410) {
            return new PushResult(false, errorCode: $reason, tokenInvalid: true);
        }

        if ($reason === 'ExpiredProviderToken' || $reason === 'InvalidProviderToken') {
            Cache::forget(self::TOKEN_CACHE_KEY);
        }

        return new PushResult(false, errorCode: $reason, retryable: $response->status() === 429 || $response->serverError() || $reason === 'ExpiredProviderToken');
    }

    private function providerToken(): string
    {
        return Cache::remember(self::TOKEN_CACHE_KEY, now()->addMinutes(self::TOKEN_MINUTES), fn (): string => $this->sign());
    }

    private function sign(): string
    {
        $header = $this->base64Url((string) json_encode(['alg' => 'ES256', 'kid' => (string) $this->settings->apns_key_id]));
        $claims = $this->base64Url((string) json_encode(['iss' => (string) $this->settings->apns_team_id, 'iat' => now()->getTimestamp()]));
        $key = openssl_pkey_get_private($this->pem((string) $this->settings->apns_private_key));

        if ($key === false || ! openssl_sign($header.'.'.$claims, $der, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('The APNs key could not sign the provider token.');
        }

        return $header.'.'.$claims.'.'.$this->base64Url($this->rawSignature($der));
    }

    /** A one-line password box drops the line breaks of the pasted .p8 text; the key is put back into lines of 64 characters. */
    private function pem(string $text): string
    {
        $body = preg_replace('/-----[A-Z ]+-----|\s+/', '', $text) ?? '';

        return "-----BEGIN PRIVATE KEY-----\n".chunk_split($body, 64, "\n").'-----END PRIVATE KEY-----';
    }

    /** OpenSSL gives an ASN.1 (DER) signature; a JWT wants the two 32-byte numbers R and S one after the other. */
    private function rawSignature(string $der): string
    {
        $offset = 3;
        $rLength = ord($der[$offset]);
        $r = substr($der, $offset + 1, $rLength);
        $offset += $rLength + 2;
        $sLength = ord($der[$offset]);
        $s = substr($der, $offset + 1, $sLength);

        return str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT).str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
