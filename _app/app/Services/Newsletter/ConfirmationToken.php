<?php

declare(strict_types=1);

namespace App\Services\Newsletter;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use JsonException;

/**
 * The self-contained, expiring token inside a newsletter confirmation link (IYS-08). It is encrypted, so the address is not readable
 * in the link and cannot be changed; nothing is stored until the link is confirmed.
 */
final class ConfirmationToken
{
    public function make(string $email, string $locale): string
    {
        $payload = json_encode(['e' => $email, 'l' => $locale, 'x' => now()->addHours(config()->integer('newsletter.confirm_ttl_hours'))->getTimestamp()], JSON_THROW_ON_ERROR);

        return rtrim(strtr(base64_encode(Crypt::encryptString($payload)), '+/', '-_'), '=');
    }

    /**
     * @return array{email: string, locale: string}|null null when the token is damaged or expired
     */
    public function read(string $token): ?array
    {
        $raw = base64_decode(strtr($token, '-_', '+/'), true);

        if ($raw === false) {
            return null;
        }

        try {
            $payload = json_decode(Crypt::decryptString($raw), true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            return null;
        }

        if (! is_array($payload) || ! is_string($payload['e'] ?? null) || ! is_string($payload['l'] ?? null) || ! is_int($payload['x'] ?? null) || $payload['x'] < now()->getTimestamp()) {
            return null;
        }

        return ['email' => $payload['e'], 'locale' => $payload['l']];
    }
}
