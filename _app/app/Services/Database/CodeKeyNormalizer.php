<?php

declare(strict_types=1);

namespace App\Services\Database;

/**
 * The canonical form of a general `code_key` column: lower `snake_case` ASCII, written once and never changed
 * (docs/04-database/conventions.md §4). Every form that creates such a code validates with this one pattern.
 */
final class CodeKeyNormalizer
{
    public const string PATTERN = '/^[a-z][a-z0-9_]*$/D';

    public static function isCanonical(string $code): bool
    {
        return preg_match(self::PATTERN, $code) === 1;
    }
}
