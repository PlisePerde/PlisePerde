<?php

declare(strict_types=1);

namespace App\Services\Backup\Drive;

use App\Services\Backup\BackupException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Exchanges the credentials for a short-lived OAuth 2.0 access token at Google's token endpoint. A service account
 * signs a JWT (RS256; claims iss, scope, aud, iat, exp) and sends it with the `jwt-bearer` grant; an authorized user
 * sends its refresh token. Source: developers.google.com/identity/protocols/oauth2/service-account and /web-server.
 * Error messages carry Google's error code only, never a key or a token.
 */
final readonly class DriveAccessToken
{
    private const string JWT_GRANT = 'urn:ietf:params:oauth:grant-type:jwt-bearer';

    private const string REFRESH_GRANT = 'refresh_token';

    /**
     * @throws BackupException
     */
    public function issue(DriveCredentials $credentials): string
    {
        $form = $credentials->type === DriveCredentials::SERVICE_ACCOUNT
            ? ['grant_type' => self::JWT_GRANT, 'assertion' => $this->signedJwt($credentials)]
            : ['grant_type' => self::REFRESH_GRANT, 'client_id' => $credentials->field('client_id'), 'client_secret' => $credentials->field('client_secret'), 'refresh_token' => $credentials->field('refresh_token')];

        try {
            $response = Http::asForm()->timeout(config()->integer('ops_backup.drive.timeout_seconds'))->post(config()->string('ops_backup.drive.token_url'), $form);
        } catch (Throwable $exception) {
            throw new BackupException('Google did not answer the token request ('.class_basename($exception).').');
        }

        $token = $response->json('access_token');

        if (! $response->successful() || ! is_string($token) || $token === '') {
            $error = $response->json('error');

            throw new BackupException('Google refused the Drive credentials (HTTP '.$response->status().(is_string($error) ? ', '.$error : '').'); check settings: backup.drive_credentials.');
        }

        return $token;
    }

    /**
     * @throws BackupException
     */
    private function signedJwt(DriveCredentials $credentials): string
    {
        $issuedAt = now()->getTimestamp();
        $base = $this->encode(['alg' => 'RS256', 'typ' => 'JWT']).'.'.$this->encode([
            'iss' => $credentials->field('client_email'),
            'scope' => config()->string('ops_backup.drive.scope'),
            'aud' => config()->string('ops_backup.drive.token_url'),
            'iat' => $issuedAt,
            'exp' => $issuedAt + config()->integer('ops_backup.drive.token_lifetime_seconds'),
        ]);

        $key = openssl_pkey_get_private($credentials->field('private_key'));

        if ($key === false || ! openssl_sign($base, $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new DriveNotConfigured('The private key of the Google Drive service account cannot be read (settings: backup.drive_credentials).');
        }

        return $base.'.'.$this->base64Url($signature);
    }

    /**
     * @param  array<string, int|string>  $data
     */
    private function encode(array $data): string
    {
        return $this->base64Url(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    private function base64Url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
