<?php

declare(strict_types=1);

namespace App\Services\Database;

/**
 * Order independent view of a value that has been through a JSON column.
 *
 * MySQL stores a JSON object with its keys sorted and its text reformatted, SQLite keeps the text it was given. Two
 * documents are therefore compared in canonical form (object keys sorted, list order kept), never as raw text or with
 * `===` on the decoded arrays.
 */
final class JsonDocument
{
    /**
     * Object keys sorted at every depth; a list keeps its order because that order is data.
     */
    public static function canonical(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $canonical = array_map(self::canonical(...), $value);

        if (! array_is_list($canonical)) {
            ksort($canonical, SORT_STRING);
        }

        return $canonical;
    }

    public static function same(mixed $first, mixed $second): bool
    {
        return self::canonical($first) === self::canonical($second);
    }

    /**
     * Compares two JSON texts by content; text that is not valid JSON only equals the identical text.
     */
    public static function sameText(?string $first, ?string $second): bool
    {
        if ($first === null || $second === null || ! json_validate($first) || ! json_validate($second)) {
            return $first === $second;
        }

        return self::same(json_decode($first, true), json_decode($second, true));
    }
}
