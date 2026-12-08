<?php

declare(strict_types=1);

namespace App\Services\Localization;

use Locale;

/**
 * The name of a content language in the reader's language ("İngilizce", "Turkish"), for content shown outside its own
 * language (YRM-26).
 */
final class LanguageLabel
{
    public static function of(string $contentLocale, string $readerLocale): string
    {
        return (string) Locale::getDisplayLanguage($contentLocale, $readerLocale);
    }
}
