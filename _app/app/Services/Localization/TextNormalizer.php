<?php

declare(strict_types=1);

namespace App\Services\Localization;

use Normalizer;

/**
 * Unicode NFC for every visible text (conventions.md section 4): a decomposed spelling ("i" followed by a combining dot, "a"
 * followed by a combining diaeresis) is stored and folded like the composed letter. Text that is not valid UTF-8 is left as it is
 * for the validation rules to refuse.
 */
final class TextNormalizer
{
    public static function nfc(string $text): string
    {
        if ($text === '' || Normalizer::isNormalized($text)) {
            return $text;
        }

        $normalized = Normalizer::normalize($text);

        return $normalized === false ? $text : $normalized;
    }
}
