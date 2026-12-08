<?php

declare(strict_types=1);

namespace App\Services\Identity;

/**
 * The two rate limiter keys of one typed sign-in identifier: one per address (identifier and IP) and one across all addresses.
 * The identifier is only ever stored as a hash of its normalized form, so every spelling of one number or dealer code shares one
 * counter (MUS-27, security.md §4).
 */
final readonly class SignInThrottleKeys
{
    public function __construct(private IdentifierDigest $digest) {}

    public function perAddress(string $identifier, ?string $ip): string
    {
        return 'customer-login:'.$this->digest->of($identifier).'|'.$ip;
    }

    public function everywhere(string $identifier): string
    {
        return 'customer-login-all:'.$this->digest->of($identifier);
    }
}
