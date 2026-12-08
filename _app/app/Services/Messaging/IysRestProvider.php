<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\IysProvider;
use App\Data\Messaging\IysChange;
use App\Data\Messaging\IysChanges;
use App\Data\Messaging\IysResult;
use App\Services\Localization\TurkishText;
use App\Settings\MessagingSettings;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * The İYS REST API (IYS-12, IYS-13). Credentials (user, password, İYS code) come from the encrypted `messaging.iys_credentials`
 * and the brand code from `messaging.iys_brand_code`; nothing is written to logs. A consent is added with
 * POST /sps/{iysCode}/brands/{brandCode}/consents and the recipient's own changes are read from
 * GET /sps/{iysCode}/brands/{brandCode}/consents/changes. Server errors, rate limits and lost connections are retryable;
 * anything else the İYS rejects is final. The exact field names must be checked against the live account (docs/08-legal/iys.md §İYS hesabı).
 */
final readonly class IysRestProvider implements IysProvider
{
    public function __construct(private MessagingSettings $settings) {}

    public static function isConfigured(MessagingSettings $settings): bool
    {
        $credentials = $settings->iys_credentials;

        return is_string($settings->iys_brand_code) && $settings->iys_brand_code !== ''
            && self::filled($credentials, 'username') && self::filled($credentials, 'password') && self::filled($credentials, 'iys_code');
    }

    public function code(): string
    {
        return 'iys';
    }

    public function send(string $recipientKey, string $channel, string $action, DateTimeInterface $occurredAt, string $reference): IysResult
    {
        $type = config()->array('iys.api.types')[$channel] ?? null;

        // IYS-05: a channel the İYS does not manage (WhatsApp until the lawyer confirms it falls under MESAJ) is never sent under another type.
        if ($type === null) {
            return new IysResult(false, null, 'CHANNEL_NOT_MANAGED');
        }

        $payload = [
            'type' => $type,
            'source' => config()->string('iys.api.source'),
            'status' => config()->array('iys.api.statuses')[$action] ?? $action,
            'recipient' => $recipientKey,
            'recipientType' => config()->string('iys.api.recipient_type'),
            'consentDate' => new DateTimeImmutable('@'.$occurredAt->getTimestamp())->setTimezone(new DateTimeZone(config()->string('iys.api.timezone')))->format('Y-m-d H:i:s'),
            'transactionId' => $reference,
        ];

        try {
            $response = $this->call(fn (PendingRequest $request): Response => $request->post($this->consentsUrl(), $payload));
        } catch (ConnectionException) {
            return new IysResult(false, null, 'CONNECTION', true);
        }

        if ($response->successful()) {
            return new IysResult(true, (string) ($response->json('transactionId') ?? $reference));
        }

        $code = (string) ($response->json('errors.0.code') ?? $response->json('code') ?? 'HTTP_'.$response->status());

        return new IysResult(false, null, $code, $response->status() === 429 || $response->serverError());
    }

    public function changes(?string $cursor): IysChanges
    {
        $query = ['limit' => config()->integer('iys.api.page_size')] + ($cursor === null ? [] : ['after' => $cursor]);

        try {
            $response = $this->call(fn (PendingRequest $request): Response => $request->get($this->consentsUrl().'/changes', $query));
        } catch (ConnectionException) {
            return new IysChanges([], $cursor);
        }

        if (! $response->successful()) {
            return new IysChanges([], $cursor);
        }

        $types = array_flip(config()->array('iys.api.types'));
        $statuses = array_flip(config()->array('iys.api.statuses'));
        $zone = new DateTimeZone(config()->string('iys.api.timezone'));
        $changes = [];

        foreach ((array) $response->json('list', []) as $row) {
            $change = is_array($row) ? $this->change($row, $types, $statuses, $zone) : null;

            if ($change instanceof IysChange) {
                $changes[] = $change;
            }
        }

        $next = $response->json('after');

        return new IysChanges($changes, is_string($next) && $next !== '' ? $next : $cursor);
    }

    /**
     * @param  array<mixed>  $row
     * @param  array<string, string>  $types
     * @param  array<string, string>  $statuses
     */
    private function change(array $row, array $types, array $statuses, DateTimeZone $zone): ?IysChange
    {
        $channel = $types[(string) ($row['type'] ?? '')] ?? null;
        $action = $statuses[(string) ($row['status'] ?? '')] ?? null;
        $recipient = (string) ($row['recipient'] ?? '');
        $reference = (string) ($row['transactionId'] ?? '');

        if ($channel === null || $action === null || $recipient === '' || $reference === '') {
            return null;
        }

        try {
            $at = new DateTimeImmutable((string) ($row['consentDate'] ?? 'now'), $zone);
        } catch (Throwable) {
            return null;
        }

        return new IysChange($channel === 'email' ? app(TurkishText::class)->lower($recipient, 'en') : $recipient, $channel, $action, $at, $reference);
    }

    /**
     * Runs a call with a bearer token; one 401 refreshes the token and repeats the call.
     *
     * @param  callable(PendingRequest): Response  $call
     *
     * @throws ConnectionException
     */
    private function call(callable $call): Response
    {
        $response = $call($this->request());

        if ($response->status() === 401) {
            Cache::forget($this->tokenKey());
            $response = $call($this->request());
        }

        return $response;
    }

    private function request(): PendingRequest
    {
        return Http::timeout(config()->integer('iys.api.timeout_seconds'))->acceptJson()->withToken($this->token());
    }

    private function token(): string
    {
        $cached = Cache::get($this->tokenKey());

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $credentials = $this->settings->iys_credentials;
        $response = Http::timeout(config()->integer('iys.api.timeout_seconds'))->acceptJson()->asForm()->post($this->base().'/oauth2/token', [
            'grant_type' => 'password', 'username' => (string) $credentials['username'], 'password' => (string) $credentials['password'],
        ]);
        $token = $response->successful() ? (string) $response->json('access_token') : '';

        // A failed login is not cached: the next call asks again instead of sending an empty bearer for minutes.
        if ($token !== '') {
            Cache::put($this->tokenKey(), $token, config()->integer('iys.api.token_ttl_seconds'));
        }

        return $token;
    }

    private function consentsUrl(): string
    {
        $credentials = $this->settings->iys_credentials;

        return $this->base().'/sps/'.rawurlencode((string) $credentials['iys_code']).'/brands/'.rawurlencode((string) $this->settings->iys_brand_code).'/consents';
    }

    private function base(): string
    {
        return rtrim(config()->string('iys.api.base_url'), '/');
    }

    private function tokenKey(): string
    {
        return 'iys:token:'.hash('sha256', $this->base().'|'.($this->settings->iys_credentials['username'] ?? ''));
    }

    /**
     * @param  array<int|string, mixed>  $credentials
     */
    private static function filled(array $credentials, string $key): bool
    {
        return isset($credentials[$key]) && is_string($credentials[$key]) && $credentials[$key] !== '';
    }
}
