<?php

declare(strict_types=1);

namespace App\Services\Security;

/**
 * The one way a client address or user agent is kept as proof (ADR 0150): HMAC-SHA256 keyed from the application key, never a bare hash
 * (an unkeyed SHA-256 of an IPv4 address is reversed by brute force). `privacy.digest_key_version` rotates the key; the empty
 * default keeps the digests already stored matching. A digest lives as long as the row that owns it (data-retention.md).
 */
final readonly class RequestDigest
{
    public function ip(?string $address): ?string
    {
        return $this->of($address);
    }

    public function userAgent(?string $userAgent): ?string
    {
        return $this->of($userAgent);
    }

    private function of(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $version = config()->string('privacy.digest_key_version');
        $key = config()->string('app.key').($version === '' ? '' : '|digest:'.$version);

        return hash_hmac('sha256', $value, $key);
    }
}
