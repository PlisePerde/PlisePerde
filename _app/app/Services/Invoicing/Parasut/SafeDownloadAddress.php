<?php

declare(strict_types=1);

namespace App\Services\Invoicing\Parasut;

/**
 * Judges whether a file address handed out by the integrator may be fetched by this server (ADR-0120): https only, no
 * credentials inside the address, and never a host written as a private, loopback or link-local address or as a bare
 * internal name. Names are not resolved here (a lookup would block the worker); the request itself carries no credential.
 */
final readonly class SafeDownloadAddress
{
    public function allows(string $url): bool
    {
        $parts = parse_url($url);

        if (! is_array($parts) || preg_match('/^https$/i', (string) ($parts['scheme'] ?? '')) !== 1 || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $host = trim((string) ($parts['host'] ?? ''), '[]');

        if ($host === '' || preg_match('/^localhost$/i', $host) === 1 || ! str_contains($host, '.') && filter_var($host, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) === false) {
            // A name must end in a label with a letter: octal, decimal and hex spellings of an address (0177.0.0.1, 2130706433) are read as IPv4 by resolvers.
            return preg_match('/[a-z][a-z0-9-]*$/i', $host) === 1;
        }

        return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false && ! $this->isSharedAddressSpace($host);
    }

    /**
     * 100.64.0.0/10 (carrier-grade NAT) is neither private nor reserved for PHP's filter, yet is not a public host.
     */
    private function isSharedAddressSpace(string $host): bool
    {
        $long = ip2long($host);

        return $long !== false && ($long & 0xFFC00000) === ip2long('100.64.0.0');
    }
}
