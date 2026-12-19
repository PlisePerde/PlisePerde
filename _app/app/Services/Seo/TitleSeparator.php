<?php

declare(strict_types=1);

namespace App\Services\Seo;

/**
 * One separator for every title of the shop, in every language (ADR-0848, user decision 18.12.2026): the pipe sets the brand and the
 * other parts of a title apart ("Sık Sorulan Sorular | Plise Perde"). The brand itself is never translated: it is the site's name.
 * A colon inside a title an editor wrote is part of the wording, not a separator, and is kept.
 */
final class TitleSeparator
{
    /** The separator with its spaces, as a title shows it. */
    public const string GLUE = ' | ';

    /** The separators the shop no longer uses between the parts of a title: dashes, the middle dot and the guillemet. */
    private const string OTHERS = '/\s[-\x{2013}\x{2014}\x{00B7}\x{00BB}]\s|[\x{2013}\x{2014}\x{00B7}\x{00BB}]/u';

    /** Another separator right before the brand, with a space after it; a hyphen needs a space before it too ("Gece-Gündüz" is a word). */
    private const string TRAILING = '/\s*(?:\s-|[\x{2013}\x{2014}\x{00B7}\x{00BB}])\s+$/u';

    /**
     * A title template that sets its parts apart with anything but the pipe ("{title} - {brand}") is refused.
     */
    public static function templateUsesOther(string $template): bool
    {
        return preg_match(self::OTHERS, $template) === 1;
    }

    /**
     * A title that ends with the brand after another separator ("Sözleşme - Plise Perde"): the editor is told to write the pipe.
     */
    public static function brandAfterOther(string $title, string $brand, string $locale): bool
    {
        $before = self::beforeBrand($title, $brand, $locale);

        return $before !== null && preg_match(self::TRAILING, $before) === 1;
    }

    /**
     * The same title with the pipe before the brand at its end ("Sözleşme - Plise Perde" → "Sözleşme | Plise Perde"); any other
     * title is returned as it is.
     */
    public static function normalised(string $title, string $brand, string $locale): string
    {
        if (! self::brandAfterOther($title, $brand, $locale)) {
            return $title;
        }

        $before = (string) self::beforeBrand($title, $brand, $locale);

        return rtrim((string) preg_replace(self::TRAILING, '', $before)).self::GLUE.trim(mb_substr(trim($title), mb_strlen($before)));
    }

    /**
     * The part of the title before the brand at its end, spaces kept; null when the title does not end with the brand.
     */
    private static function beforeBrand(string $title, string $brand, string $locale): ?string
    {
        $title = trim($title);
        $brand = trim($brand);
        $length = mb_strlen($brand);

        if ($brand === '' || mb_strlen($title) <= $length || FoldedText::of(mb_substr($title, -$length), $locale) !== FoldedText::of($brand, $locale)) {
            return null;
        }

        return mb_substr($title, 0, -$length);
    }
}
