<?php

declare(strict_types=1);

namespace App\Services\Content\RelatedLinks;

use App\Services\Localization\TurkishText;

/**
 * Turns text into comparable words for one language (ADR-0789): lower case in the language's own rules, plain letters, no stop words
 * and no short words, each cut to a stem so plural and case endings meet.
 */
final readonly class RelatedLinkText
{
    public function __construct(private TurkishText $text) {}

    /**
     * Words in order, whole (not stemmed), plain letters.
     *
     * @return list<string>
     */
    public function words(string $text, string $locale): array
    {
        $folded = $this->text->fold($text, $locale);
        preg_match_all('/[a-z]+/', $folded, $found);
        $stop = array_flip(config()->array('internal_links.stop_words.'.$locale, []));
        $min = config()->integer('internal_links.min_word_length');

        return array_values(array_filter($found[0], static fn (string $word): bool => strlen($word) >= $min && ! isset($stop[$word])));
    }

    /**
     * @return list<string>
     */
    public function stems(string $text, string $locale): array
    {
        return array_map(fn (string $word): string => $this->stem($word, $locale), $this->words($text, $locale));
    }

    public function stem(string $word, string $locale): string
    {
        return substr($word, 0, config()->integer('internal_links.stem_length.'.$locale, 5));
    }

    /**
     * Stems joined by one space, for phrase search.
     */
    public function phrase(string $text, string $locale): string
    {
        return ' '.implode(' ', $this->stems($text, $locale)).' ';
    }
}
