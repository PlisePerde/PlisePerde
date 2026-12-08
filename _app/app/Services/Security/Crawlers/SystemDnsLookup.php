<?php

declare(strict_types=1);

namespace App\Services\Security\Crawlers;

/**
 * The resolver of the server. A failed lookup is an empty answer: the visitor is then simply not a verified crawler.
 */
final readonly class SystemDnsLookup implements DnsLookup
{
    public function hostOf(string $address): ?string
    {
        $host = @gethostbyaddr($address);

        return is_string($host) && $host !== $address ? $host : null;
    }

    public function addressesOf(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        $addresses = [];

        foreach (is_array($records) ? $records : [] as $record) {
            $address = $record['ip'] ?? $record['ipv6'] ?? null;

            if (is_string($address)) {
                $addresses[] = $address;
            }
        }

        return $addresses;
    }
}
