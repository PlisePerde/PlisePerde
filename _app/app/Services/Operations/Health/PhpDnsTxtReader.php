<?php

declare(strict_types=1);

namespace App\Services\Operations\Health;

use App\Contracts\DnsTxtReader;

/**
 * TXT records through PHP's own resolver. `dns_get_record` returns false both when the host has no such record and when nothing
 * answered, so a false is told apart by asking for the address, name server and mail records of the host and its parents: an answer
 * there means the resolver works and the record is simply not published (an empty list); no answer anywhere means the lookup itself
 * failed (null). PHP has no timeout argument, so the resolver's own limit is set where the C library reads it (`RES_OPTIONS`).
 */
final class PhpDnsTxtReader implements DnsTxtReader
{
    public function read(string $host): ?array
    {
        $records = $this->ask($host, DNS_TXT);

        if ($records === false) {
            return $this->resolverWorks($host) ? [] : null;
        }

        $texts = [];

        foreach ($records as $record) {
            $text = $record['txt'] ?? null;

            if (is_string($text)) {
                $texts[] = $text;
            }
        }

        return $texts;
    }

    private function resolverWorks(string $host): bool
    {
        $labels = explode('.', $host);

        while (count($labels) >= 2) {
            $answer = $this->ask(implode('.', $labels), DNS_A | DNS_AAAA | DNS_NS | DNS_MX);

            if ($answer !== false && $answer !== []) {
                return true;
            }

            array_shift($labels);
        }

        return false;
    }

    /**
     * @return array<int, array<string, mixed>>|false
     */
    private function ask(string $host, int $type): array|false
    {
        $previous = getenv('RES_OPTIONS');
        putenv('RES_OPTIONS=timeout:'.config()->integer('mail_health.dns_timeout_seconds').' attempts:'.config()->integer('mail_health.dns_attempts'));

        try {
            return @dns_get_record($host, $type);
        } finally {
            putenv($previous === false ? 'RES_OPTIONS' : 'RES_OPTIONS='.$previous);
        }
    }
}
