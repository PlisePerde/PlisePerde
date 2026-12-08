<?php

declare(strict_types=1);

namespace App\Services\Merchant\Api;

use App\Data\Merchant\MerchantApiAccount;
use App\Exceptions\Merchant\MerchantApiException;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * OAuth access token of a Google service account (RFC 7523 JWT bearer grant), signed with the account's own key and cached
 * until shortly before it expires. No Google client library is needed for this one call.
 */
final readonly class GoogleAccessToken
{
    private const int LIFETIME_SECONDS = 3600;

    private const int CACHE_MARGIN_SECONDS = 300;

    /**
     * @throws MerchantApiException
     */
    public function for(MerchantApiAccount $account): string
    {
        $key = 'merchant.api.token.'.sha1($account->clientEmail);
        $cached = Cache::get($key);

        if (is_string($cached) && $cached !== '') {
            try {
                return Crypt::decryptString($cached);
            } catch (DecryptException) {
                // An entry written before the token was encrypted, or under another key: ask Google again.
            }
        }

        $token = $this->request($account);
        Cache::put($key, Crypt::encryptString($token), now()->addSeconds(self::LIFETIME_SECONDS - self::CACHE_MARGIN_SECONDS));

        return $token;
    }

    private function request(MerchantApiAccount $account): string
    {
        try {
            $response = Http::asForm()->timeout(config()->integer('merchant.api.token_timeout_seconds'))->post(config()->string('merchant.api.token_url'), [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $this->assertion($account),
            ]);
        } catch (ConnectionException) {
            throw MerchantApiException::token('the token endpoint could not be reached');
        }

        $token = $response->json('access_token');

        if (! $response->successful() || ! is_string($token) || $token === '') {
            throw MerchantApiException::token('the token endpoint answered '.$response->status());
        }

        return $token;
    }

    private function assertion(MerchantApiAccount $account): string
    {
        $issuedAt = time();
        $header = $this->encode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->encode((string) json_encode([
            'iss' => $account->clientEmail,
            'scope' => config()->string('merchant.api.scope'),
            'aud' => config()->string('merchant.api.token_url'),
            'iat' => $issuedAt,
            'exp' => $issuedAt + self::LIFETIME_SECONDS,
        ]));

        $signature = '';

        if (! openssl_sign($header.'.'.$claims, $signature, $account->privateKey(), OPENSSL_ALGO_SHA256)) {
            throw MerchantApiException::token('the private key cannot sign');
        }

        return $header.'.'.$claims.'.'.$this->encode($signature);
    }

    private function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
