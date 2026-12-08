<?php

declare(strict_types=1);

namespace App\Services\Seo;

/**
 * Cuts a text to a length on a word boundary and marks the cut with an ellipsis. Unlike `Str::limit(…, preserveWords: true)`, whose
 * `\b` is ASCII-only, it never splits a word that holds letters such as "ü" or "ı" (a Turkish or German description must not end in "m…").
 */
final class WordLimit
{
    private const string ELLIPSIS = '…';

    /**
     * @param  int  $limit  the most characters the result may hold, the ellipsis included
     */
    public static function of(string $text, int $limit): string
    {
        $text = trim($text);

        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        $room = max(1, $limit - mb_strlen(self::ELLIPSIS));
        $cut = mb_substr($text, 0, $room);
        $splitsWord = preg_match('/[\p{L}\p{N}]/u', mb_substr($text, $room, 1)) === 1;

        if ($splitsWord && preg_match('/^(.+?)[\s\p{P}]+[^\s\p{P}]*$/us', $cut, $match) === 1) {
            $cut = $match[1];
        }

        return rtrim($cut, " \t\n\r\0\x0B,;:-–—").self::ELLIPSIS;
    }
}
