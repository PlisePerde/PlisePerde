<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as FrameworkTrustProxies;

/**
 * Believes X-Forwarded-* headers (and so the client IP every rate limiter keys on) only from the proxies named in
 * `security.trusted_proxies` (ADR 0076). Nothing is trusted until the deployment names its proxy or CDN.
 */
final class TrustProxies extends FrameworkTrustProxies
{
    /**
     * @return array<int, string>|string
     */
    protected function proxies(): array|string
    {
        $configured = trim(config()->string('security.trusted_proxies'));

        if ($configured === '') {
            return [];
        }

        return $configured === '*' ? '*' : array_values(array_filter(array_map(trim(...), explode(',', $configured)), static fn (string $ip): bool => $ip !== ''));
    }
}
