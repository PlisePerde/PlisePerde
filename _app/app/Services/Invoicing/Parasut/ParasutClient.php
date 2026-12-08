<?php

declare(strict_types=1);

namespace App\Services\Invoicing\Parasut;

use App\Exceptions\Invoicing\IntegratorBusyException;
use App\Exceptions\Invoicing\InvoiceException;
use App\Services\Invoicing\ProviderMessageRedactor;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Authenticated calls to Paraşüt API v4 (devhub.parasut.com/openapi.json, 4.1.0). A 401 renews the token once and repeats
 * the call once; a 429 closes the driver for a short while; a read is repeated on a connection error or 5xx, a write is
 * left to the outbox with its idempotency key. Nothing is logged here: requests carry the buyer's personal data.
 */
final readonly class ParasutClient
{
    private const int ERROR_PART_LENGTH = 160;

    public function __construct(private ParasutAccount $account, private ParasutTokens $tokens) {}

    /**
     * @param  array<string, string>  $query
     */
    public function get(string $path, array $query = [], bool $companyScoped = true): Response
    {
        return $this->call('GET', $path, $query, null, $companyScoped);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    public function post(string $path, array $body): Response
    {
        return $this->call('POST', $path, [], $body, true);
    }

    /**
     * Downloads a file from a short-lived address Paraşüt handed out; the address itself is the credential.
     */
    public function download(string $url): string
    {
        if (! str_starts_with($url, 'https://')) {
            throw InvoiceException::integrator('Paraşüt handed out a file address that does not use https.');
        }

        if (! (new SafeDownloadAddress)->allows($url)) {
            throw InvoiceException::integrator('Paraşüt handed out a file address that points into a private network.');
        }

        try {
            $response = $this->base()->get($url);
        } catch (ConnectionException) {
            throw new IntegratorBusyException('Paraşüt file could not be downloaded.');
        }

        if (! $response->successful()) {
            throw InvoiceException::integrator('Paraşüt file download failed (HTTP '.$response->status().').');
        }

        return $response->body();
    }

    /**
     * "HTTP 422: title — detail (pointer)" from a JSON:API error body; a 402 carries plain strings instead of objects.
     */
    public function describe(Response $response): string
    {
        $parts = [];
        $errors = $response->json('errors');

        foreach (is_array($errors) ? $errors : [] as $error) {
            if (is_string($error)) {
                $parts[] = $error;

                continue;
            }

            if (! is_array($error)) {
                continue;
            }

            $text = trim(($error['title'] ?? '').' — '.($error['detail'] ?? ''), ' —');
            $pointer = $error['source']['pointer'] ?? null;
            $parts[] = is_string($pointer) ? $text.' ('.$pointer.')' : $text;
        }

        $parts = array_map(static fn (string $part): string => Str::limit($part, self::ERROR_PART_LENGTH, '…'), array_filter($parts));

        return 'Paraşüt HTTP '.$response->status().($parts === [] ? '' : ': '.ProviderMessageRedactor::redact(implode('; ', $parts)));
    }

    /**
     * @param  array<string, string>  $query
     * @param  array<string, mixed>|null  $body
     */
    private function call(string $method, string $path, array $query, ?array $body, bool $companyScoped): Response
    {
        if (Cache::has($this->cooldownKey())) {
            throw new IntegratorBusyException('Paraşüt request limit was reached; waiting before the next call.');
        }

        $url = $this->account->apiBaseUrl().($companyScoped ? '/'.$this->account->companyId() : '').'/'.ltrim($path, '/');
        $response = $this->send($method, $url, $query, $body, $this->tokens->accessToken());

        if ($response->status() === 401) {
            $response = $this->send($method, $url, $query, $body, $this->tokens->accessToken(renew: true));
        }

        if ($response->status() === 401) {
            throw InvoiceException::integrator('Paraşüt refused the access token twice (HTTP 401); check the connected user\'s access to the company.');
        }

        if ($response->status() === 429) {
            Cache::put($this->cooldownKey(), true, config()->integer('invoicing.parasut.rate_limit_cooldown_seconds'));

            throw new IntegratorBusyException('Paraşüt request limit was reached (HTTP 429).');
        }

        return $response;
    }

    /**
     * @param  array<string, string>  $query
     * @param  array<string, mixed>|null  $body
     */
    private function send(string $method, string $url, array $query, ?array $body, string $token): Response
    {
        $request = $this->base()->withToken($token)->acceptJson();

        try {
            if ($method === 'GET') {
                return $request->retry(
                    config()->integer('invoicing.http.read_retries') + 1,
                    config()->integer('invoicing.http.read_retry_sleep_ms'),
                    static fn (Throwable $exception): bool => $exception instanceof ConnectionException || ($exception instanceof RequestException && $exception->response->serverError()),
                    throw: false,
                )->get($url, $query);
            }

            return $request->asJson()->post($url, $body ?? []);
        } catch (ConnectionException) {
            throw new IntegratorBusyException('Paraşüt could not be reached.');
        }
    }

    private function base(): PendingRequest
    {
        return Http::timeout(config()->integer('invoicing.http.timeout_seconds'))->connectTimeout(config()->integer('invoicing.http.connect_timeout_seconds'));
    }

    private function cooldownKey(): string
    {
        return 'parasut:cooldown:'.$this->account->fingerprint();
    }
}
