<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Services\Identity\EmailKey;

/**
 * Keyed, one-way digest that recognises the same person across records without storing the address (privacy requests, cash on
 * delivery refusals). It is an HMAC under the application key, so a stolen table alone cannot be reversed by hashing a list of
 * addresses. After an APP_KEY rotation the old key stays in `app.previous_keys`; `matching()` returns the digest under every key so
 * rows written before the rotation are still found, while new rows always carry `current()` (ADR 0090).
 */
final readonly class SubjectKey
{
    public static function current(string $email): string
    {
        return self::digest($email, config()->string('app.key'));
    }

    /**
     * @return list<string> the digest under the current key first, then under each previous key
     */
    public static function matching(string $email): array
    {
        $keys = [config()->string('app.key'), ...array_values(array_filter(array_map(strval(...), config()->array('app.previous_keys')), static fn (string $key): bool => $key !== ''))];

        return array_values(array_unique(array_map(static fn (string $key): string => self::digest($email, $key), $keys)));
    }

    private static function digest(string $email, string $key): string
    {
        return hash_hmac('sha256', EmailKey::of($email), $key);
    }
}
