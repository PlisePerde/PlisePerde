<?php

declare(strict_types=1);

namespace App\Services\Seo;

use Normalizer;

/**
 * Measures how wide a title (SEO-08) or a description (SEO-11a) prints in a desktop search result. Google cuts both by pixels, not
 * characters, so the panel adds the width to its character counter and the generated description is cut to fit. Advance widths are
 * Arial's, in 1/1000 em, at the result's font size (`seo.serp.title_font_px`, `seo.serp.description_font_px`); an accented letter
 * counts as its base letter and any other glyph as the average lower-case letter.
 */
final readonly class SerpTitleWidth
{
    /** The em is divided into this many font units. */
    private const int UNITS_PER_EM = 1000;

    /** Widths of the letters Arial draws as their own glyph, which the accent-stripping fallback must not replace. */
    private const array OWN_GLYPHS = ['ı' => 278, 'İ' => 278, 'ß' => 611, 'Æ' => 1000, 'æ' => 889, 'Ø' => 778, 'ø' => 556, 'Œ' => 1000, 'œ' => 944];

    /** Width of a glyph the table does not know. */
    private const int FALLBACK_UNITS = 556;

    /** @var array<int|string, int> digits are integer keys in PHP */
    private const array ASCII = [
        ' ' => 278, '!' => 278, '"' => 355, '#' => 556, '$' => 556, '%' => 889, '&' => 667, "'" => 191, '(' => 333, ')' => 333, '*' => 389, '+' => 584,
        ',' => 278, '-' => 333, '.' => 278, '/' => 278, ':' => 278, ';' => 278, '<' => 584, '=' => 584, '>' => 584, '?' => 556, '@' => 1015,
        'A' => 667, 'B' => 667, 'C' => 722, 'D' => 722, 'E' => 667, 'F' => 611, 'G' => 778, 'H' => 722, 'I' => 278, 'J' => 500, 'K' => 667, 'L' => 556,
        'M' => 833, 'N' => 722, 'O' => 778, 'P' => 667, 'Q' => 778, 'R' => 722, 'S' => 667, 'T' => 611, 'U' => 722, 'V' => 667, 'W' => 944, 'X' => 667,
        'Y' => 667, 'Z' => 611, '[' => 278, '\\' => 278, ']' => 278, '^' => 469, '_' => 556, '`' => 333,
        'a' => 556, 'b' => 556, 'c' => 500, 'd' => 556, 'e' => 556, 'f' => 278, 'g' => 556, 'h' => 556, 'i' => 222, 'j' => 222, 'k' => 500, 'l' => 222,
        'm' => 833, 'n' => 556, 'o' => 556, 'p' => 556, 'q' => 556, 'r' => 333, 's' => 500, 't' => 278, 'u' => 556, 'v' => 500, 'w' => 722, 'x' => 500,
        'y' => 500, 'z' => 500, '{' => 334, '|' => 260, '}' => 334, '~' => 584,
        '0' => 556, '1' => 556, '2' => 556, '3' => 556, '4' => 556, '5' => 556, '6' => 556, '7' => 556, '8' => 556, '9' => 556,
        '–' => 556, '—' => 1000, '·' => 278, '…' => 1000, '’' => 222, '‘' => 222, '“' => 333, '”' => 333, '€' => 556, '₺' => 556,
    ];

    /**
     * @return int the title's width in pixels at the result's title font size
     */
    public function pixels(string $title): int
    {
        return $this->width($title, config()->integer('seo.serp.title_font_px'));
    }

    public function maxPixels(): int
    {
        return config()->integer('seo.serp.title_max_pixels');
    }

    public function fits(string $title): bool
    {
        return $this->pixels($title) <= $this->maxPixels();
    }

    /**
     * @return int the description's width in pixels at the result's description font size
     */
    public function descriptionPixels(string $description): int
    {
        return $this->width($description, config()->integer('seo.serp.description_font_px'));
    }

    public function descriptionMaxPixels(): int
    {
        return config()->integer('seo.serp.description_max_pixels');
    }

    public function descriptionFits(string $description): bool
    {
        return $this->descriptionPixels($description) <= $this->descriptionMaxPixels();
    }

    private function width(string $text, int $fontPixels): int
    {
        $units = 0;

        foreach (mb_str_split($text) as $glyph) {
            $units += $this->units($glyph);
        }

        return (int) round($units * $fontPixels / self::UNITS_PER_EM);
    }

    private function units(string $glyph): int
    {
        if (isset(self::OWN_GLYPHS[$glyph])) {
            return self::OWN_GLYPHS[$glyph];
        }

        if (isset(self::ASCII[$glyph])) {
            return self::ASCII[$glyph];
        }

        $base = preg_replace('/\p{Mn}/u', '', (string) Normalizer::normalize($glyph, Normalizer::FORM_D));

        return ! in_array($base, [null, '', $glyph], true) ? $this->units($base) : self::FALLBACK_UNITS;
    }
}
