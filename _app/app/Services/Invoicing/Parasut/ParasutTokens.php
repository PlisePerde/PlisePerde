<?php

declare(strict_types=1);

namespace App\Services\Invoicing\Parasut;

use App\Exceptions\Invoicing\IntegratorBusyException;
use App\Exceptions\Invoicing\InvoiceException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Paraşüt OAuth 2.0 tokens (devhub.parasut.com/oauth-rehberi). The short-lived access token is cached encrypted and
 * renewed with the refresh token only when needed, by one process at a time; a rotated refresh token is saved at once.
 * Lifetimes are read from each response, never assumed.
 */
final readonly class ParasutTokens
{
    private const int MINIMUM_TTL_SECONDS = 1;

    public function __construct(private ParasutAccount $account) {}

    /**
     * @param  bool  $renew  ask for a new token even when one is cached (after an unexpected 401)
     */
    public function accessToken(bool $renew = false): string
    {
        $cached = $renew ? null : $this->cached();

        if ($cached !== null) {
            return $cached;
        }

        $seconds = config()->integer('invoicing.parasut.token_lock_seconds');

        try {
            return Cache::lock($this->key().':lock', $seconds)->block($seconds, fn (): string => ($renew ? null : $this->cached()) ?? $this->refresh());
        } catch (LockTimeoutException) {
            throw new IntegratorBusyException('Paraşüt token is being renewed by another process.');
        }
    }

    /**
     * Turns the authorization code of the panel's connect step into the first token pair.
     */
    public function exchange(string $code, string $codeVerifier, string $redirectUri): void
    {
        $this->remember($this->tokenRequest([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'code_verifier' => $codeVerifier,
        ]));
    }

    private function refresh(): string
    {
        $refreshToken = $this->account->value('refresh_token') ?? throw InvoiceException::integrator('Paraşüt account is not connected yet; connect it in the panel.');

        return $this->remember($this->tokenRequest(['grant_type' => 'refresh_token', 'refresh_token' => $refreshToken]));
    }

    /**
     * @param  array<string, string>  $grant
     */
    private function tokenRequest(array $grant): Response
    {
        try {
            $response = Http::asForm()->acceptJson()
                ->timeout(config()->integer('invoicing.http.timeout_seconds'))
                ->connectTimeout(config()->integer('invoicing.http.connect_timeout_seconds'))
                ->post($this->account->tokenUrl(), [
                    ...$grant,
                    'client_id' => (string) $this->account->value('client_id'),
                    'client_secret' => (string) $this->account->value('client_secret'),
                ]);
        } catch (ConnectionException) {
            throw new IntegratorBusyException('Paraşüt identity service could not be reached.');
        }

        if ($response->status() === 400 && $response->json('error') === 'invalid_grant') {
            throw InvoiceException::integrator('Paraşüt authorization is no longer valid; connect the account again in the panel.');
        }

        if (! $response->successful() || ! is_string($response->json('access_token'))) {
            throw InvoiceException::integrator('Paraşüt token request failed (HTTP '.$response->status().').');
        }

        return $response;
    }

    private function remember(Response $response): string
    {
        $accessToken = (string) $response->json('access_token');
        $refreshToken = $response->json('refresh_token');

        if (is_string($refreshToken) && $refreshToken !== '' && $refreshToken !== $this->account->value('refresh_token')) {
            $this->account->storeRefreshToken($refreshToken);
        }

        $ttl = max(self::MINIMUM_TTL_SECONDS, (int) $response->json('expires_in') - config()->integer('invoicing.parasut.token_skew_seconds'));
        Cache::put($this->key(), Crypt::encryptString($accessToken), $ttl);

        return $accessToken;
    }

    private function cached(): ?string
    {
        $encrypted = Cache::get($this->key());

        if (! is_string($encrypted)) {
            return null;
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (DecryptException) {
            // The key changed since the token was cached: treat it as missing so a new one is fetched (RD-S2-014).
            return null;
        }
    }

    private function key(): string
    {
        return 'parasut:token:'.$this->account->fingerprint();
    }
}
