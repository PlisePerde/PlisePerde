<?php

declare(strict_types=1);

namespace App\Services\Security\Crawlers;

use Illuminate\Container\Attributes\Bind;

#[Bind(SystemDnsLookup::class)]
interface DnsLookup
{
    /**
     * @return string|null the host name the address points back to; null when it has none
     */
    public function hostOf(string $address): ?string;

    /**
     * @return list<string> every IPv4 and IPv6 address of the host
     */
    public function addressesOf(string $host): array;
}
