<?php

declare(strict_types=1);

namespace App\Services\Content\Texts;

/**
 * A stable fingerprint of a stored text, independent of the key order a database gives back. The importer overwrites a text
 * only while its fingerprint is one of the known earlier ones, so a text corrected in the panel is never lost.
 */
final class TextFingerprint
{
    public static function of(mixed $value): string
    {
        return hash('sha256', json_encode(self::ordered($value), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private static function ordered(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(self::ordered(...), $value);
    }
}
