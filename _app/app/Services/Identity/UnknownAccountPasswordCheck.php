<?php

declare(strict_types=1);

namespace App\Services\Identity;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * A sign-in that finds no account still checks a password against a throwaway hash of the same cost, so the answer takes as long
 * as for a real account with a wrong password and timing tells nobody which identifiers exist (MUS-24).
 */
final readonly class UnknownAccountPasswordCheck
{
    private const string CACHE_KEY = 'auth:unknown-account-hash';

    public function __construct(private Hasher $hasher, private Cache $cache) {}

    public function spend(#[SensitiveParameter] string $password): void
    {
        $hash = $this->cache->get(self::CACHE_KEY);

        // Rebuilt when the hashing cost changes, so both paths keep the same cost.
        if (! is_string($hash) || $this->hasher->needsRehash($hash)) {
            $hash = $this->hasher->make(Str::random(40));
            $this->cache->forever(self::CACHE_KEY, $hash);
        }

        $this->hasher->check($password, $hash);
    }
}
