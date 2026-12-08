<?php

declare(strict_types=1);

namespace App\Services\Settings;

/**
 * Masks encrypted setting values for panel display: only the last four characters stay visible (SET-03, AYR-07).
 */
final class SecretMasker
{
    private const int VISIBLE_CHARACTERS = 4;

    private const string MASK_CHARACTER = '•';

    public function mask(?string $secret): ?string
    {
        if ($secret === null || $secret === '') {
            return null;
        }

        if (mb_strlen($secret) <= self::VISIBLE_CHARACTERS) {
            return str_repeat(self::MASK_CHARACTER, self::VISIBLE_CHARACTERS);
        }

        return str_repeat(self::MASK_CHARACTER, 8).mb_substr($secret, -self::VISIBLE_CHARACTERS);
    }
}
