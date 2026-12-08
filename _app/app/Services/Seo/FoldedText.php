<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Services\Localization\TurkishText;

/**
 * Case- and accent-insensitive text for comparing titles, descriptions and keywords. Turkish has its own case rules
 * (`I` is `ı`, `İ` is `i`), so the language decides how lower-casing works; `strtolower` is never used on Turkish text.
 */
final class FoldedText
{
    private static ?TurkishText $text = null;

    public static function of(string $text, string $locale): string
    {
        self::$text ??= new TurkishText;

        return self::$text->fold($text, $locale);
    }
}
