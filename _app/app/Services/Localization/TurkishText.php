<?php

declare(strict_types=1);

namespace App\Services\Localization;

use Closure;
use Collator;
use Locale;
use Normalizer;
use RuntimeException;
use Transliterator;

/**
 * The single ICU-based case and slug helper (TRK-05). Turkish and Azerbaijani use the dotted/dotless
 * `i` rules; other locales use the locale-neutral ICU case mapping (e.g. German ß).
 */
final class TurkishText
{
    private const array DOTTED_I_LOCALES = ['tr', 'az'];

    /** Letters a language folds differently from plain accent removal (URL-31, url-rules.md §6.2). German umlauts become two letters. */
    private const array SLUG_SPELLINGS = [
        'de' => ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss'],
    ];

    /** Apostrophes a language drops instead of turning into a separator ("Kids' Room" → "kids-room"). */
    private const array DROPPED_APOSTROPHE_LOCALES = ['en'];

    private const array APOSTROPHES = ["'", '’', 'ʼ', '‘'];

    /** Turkish conjunctions stay lower case inside a title (turkish-writing.md 13.4, ADR 0095). */
    private const array TITLE_CONJUNCTIONS = ['ve', 'ile', 'veya'];

    /** @var array<string, Transliterator> */
    private array $transliterators = [];

    /** @var array<string, Collator> */
    private array $collators = [];

    public function upper(string $text, string $locale = 'tr'): string
    {
        return $this->transliterate($this->caseRule($locale, 'Upper'), $text);
    }

    public function lower(string $text, string $locale = 'tr'): string
    {
        return $this->transliterate($this->caseRule($locale, 'Lower'), $this->usesDottedI($locale) ? $this->repair($text) : $text);
    }

    /**
     * Unicode NFC with the artefact of a language-blind lowercase removed ("i" followed by a combining dot becomes "i"), so a
     * stored value and a typed one compare as the same text.
     */
    public function repair(string $text): string
    {
        $composed = Normalizer::normalize($text, Normalizer::FORM_C);

        return str_replace("i\u{0307}", 'i', $composed === false ? $text : $composed);
    }

    /**
     * Lowercases each word, then uppercases its first letter (ICU Any-Title is not Turkish aware). In Turkish the conjunctions
     * "ve", "ile" and "veya" stay lower case after the first word, and every part of a hyphenated word is capitalised ("E-Posta").
     */
    public function title(string $text, string $locale = 'tr'): string
    {
        $parts = preg_split('/(\s+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];
        $turkish = $this->usesDottedI($locale);
        $isFirstWord = true;
        $titled = [];

        foreach ($parts as $part) {
            if (trim($part) === '') {
                $titled[] = $part;

                continue;
            }

            $lowered = $this->lower($part, $locale);
            $titled[] = match (true) {
                $turkish && ! $isFirstWord && in_array($lowered, self::TITLE_CONJUNCTIONS, true) => $lowered,
                $turkish => implode('-', array_map(fn (string $piece): string => $this->capitalise($piece, $locale), explode('-', $lowered))),
                default => $this->capitalise($lowered, $locale),
            };
            $isFirstWord = false;
        }

        return implode('', $titled);
    }

    /**
     * Alphabetical order of two names as readers of that language expect it (TRK-25): "Çorum" comes before "Denizli", not after "Z".
     */
    public function compare(string $first, string $second, string $locale = 'tr'): int
    {
        return (int) $this->collator($locale)->compare($first, $second);
    }

    /**
     * A label map in the language's alphabetical order, keys kept.
     *
     * @template TKey of array-key
     *
     * @param  array<TKey, string>  $labels
     * @return array<TKey, string>
     */
    public function sortLabels(array $labels, string $locale = 'tr'): array
    {
        uasort($labels, fn (string $first, string $second): int => $this->compare($first, $second, $locale));

        return $labels;
    }

    /**
     * Lower-cased, accent-free text for search columns (DBC-24, ARA-08): punctuation becomes a space and runs of spaces
     * collapse to one, so "SKU: PL-0042" reads "sku pl 0042". The query side must use the same method.
     */
    public function fold(string $text, string $locale = 'tr'): string
    {
        // Composed first (NFC), so a decomposed spelling folds to the same text.
        $ascii = $this->transliterate('Any-Latin; Latin-ASCII', $this->lower(TextNormalizer::nfc($text), $locale));

        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $ascii) ?? '');
    }

    /**
     * ASCII slug in the language of the slug (URL-30, URL-31): lowercase, `ı i İ I → i`, Turkish `ç ş ğ ö ü → c s g o u`,
     * German `ä ö ü ß → ae oe ue ss`, English drops apostrophes; every other separator collapses to one hyphen.
     */
    public function slug(string $text, string $locale = 'tr'): string
    {
        $language = (string) Locale::getPrimaryLanguage($locale);
        $lowered = $this->lower(TextNormalizer::nfc($text), $locale);
        $lowered = strtr($lowered, self::SLUG_SPELLINGS[$language] ?? []);

        if (in_array($language, self::DROPPED_APOSTROPHE_LOCALES, true)) {
            $lowered = str_replace(self::APOSTROPHES, '', $lowered);
        }

        $ascii = $this->transliterate('Any-Latin; Latin-ASCII', $lowered);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $ascii) ?? '';

        return trim($slug, '-');
    }

    /**
     * Appends -2, -3 … until `$exists` reports the candidate as free.
     *
     * @param  Closure(string): bool  $exists
     */
    public function uniqueSlug(string $text, Closure $exists, string $locale = 'tr', ?int $maxLength = null): string
    {
        $base = $this->slug($text, $locale);
        $base = $maxLength === null ? $base : $this->truncateSlug($base, $maxLength);
        $candidate = $base;

        for ($suffix = 2; $exists($candidate); $suffix++) {
            $tail = '-'.$suffix;
            $candidate = ($maxLength === null ? $base : $this->truncateSlug($base, $maxLength - strlen($tail))).$tail;
        }

        return $candidate;
    }

    private function capitalise(string $lowered, string $locale): string
    {
        return $this->upper(mb_substr($lowered, 0, 1), $locale).mb_substr($lowered, 1);
    }

    private function usesDottedI(string $locale): bool
    {
        return in_array(Locale::getPrimaryLanguage($locale), self::DOTTED_I_LOCALES, true);
    }

    /**
     * Cuts an ASCII slug to a length, at a word boundary when there is one.
     */
    private function truncateSlug(string $slug, int $length): string
    {
        if (strlen($slug) <= $length) {
            return $slug;
        }

        $cut = substr($slug, 0, $length + 1);
        $boundary = strrpos($cut, '-');

        return trim($boundary === false || $boundary === 0 ? substr($slug, 0, $length) : substr($cut, 0, $boundary), '-');
    }

    private function caseRule(string $locale, string $direction): string
    {
        return ($this->usesDottedI($locale) ? 'tr-' : 'Any-').$direction;
    }

    private function collator(string $locale): Collator
    {
        return $this->collators[$locale] ??= new Collator($locale);
    }

    private function transliterate(string $rule, string $text): string
    {
        $this->transliterators[$rule] ??= Transliterator::create($rule)
            ?? throw new RuntimeException('ICU transliterator unavailable: '.$rule);

        $result = $this->transliterators[$rule]->transliterate($text);

        return $result === false ? '' : $result;
    }
}
