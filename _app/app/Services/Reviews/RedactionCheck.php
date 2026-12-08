<?php

declare(strict_types=1);

namespace App\Services\Reviews;

/**
 * Whether a redacted text was derived from the original only by masking (YRM-41, ADR-0030): every removed stretch is replaced
 * by a visible mask ("•••" or "***") and every other character stays as the author wrote it, in the same order. Nothing is
 * added, reworded or silently dropped; only emptying the whole field needs no mask. Line breaks and repeated spaces are ignored.
 */
final class RedactionCheck
{
    private const string MASK = '/•+|\*{3,}/u';

    public static function allows(?string $original, ?string $redacted): bool
    {
        $original = self::normalise($original);
        $redacted = self::normalise($redacted);

        if ($redacted === '' || $redacted === $original) {
            return true;
        }

        $kept = preg_split(self::MASK, $redacted);

        if ($kept === false || count($kept) === 1) {
            return false;
        }

        $first = array_shift($kept);
        $last = (string) array_pop($kept);

        if (! str_starts_with($original, $first) || ! str_ends_with($original, $last)) {
            return false;
        }

        // Each mask stands for at least one character; taking the earliest next match leaves the most room for the rest.
        $position = mb_strlen($first);

        foreach ($kept as $part) {
            if ($part === '') {
                continue;
            }

            $found = mb_strpos($original, $part, $position + 1);

            if ($found === false) {
                return false;
            }

            $position = $found + mb_strlen($part);
        }

        return $position < mb_strlen($original) - mb_strlen($last);
    }

    private static function normalise(?string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $text));
    }
}
