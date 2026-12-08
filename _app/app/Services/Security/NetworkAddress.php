<?php

declare(strict_types=1);

namespace App\Services\Security;

/**
 * Keeps a client address only as its network (ADR 0150): the last IPv4 octet, or the last 80 bits of an IPv6 address, are dropped. Enough
 * for abuse analysis, not a personal identifier; used by the log masker and the audit log, so a raw address is stored nowhere.
 */
final class NetworkAddress
{
    public const string UNKNOWN = '***';

    public static function anonymise(string $address): string
    {
        $packed = inet_pton($address);

        if ($packed === false) {
            return self::UNKNOWN;
        }

        $keep = strlen($packed) === 4 ? 3 : 6;

        return (string) inet_ntop(substr($packed, 0, $keep).str_repeat("\0", strlen($packed) - $keep));
    }
}
