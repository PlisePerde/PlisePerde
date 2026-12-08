<?php

declare(strict_types=1);

namespace App\Services\Search;

/**
 * The words a folded query has to find in one language: question and filler words are left aside, and every remaining word
 * may also be looked up without its plural or case ending ("perdeler" as "perde", "measuring" as "measur"), see ARA-60.
 */
final class WordForms
{
    private const int FORMS = 3;

    /**
     * @return list<string> the words a result must hold; all of them when the query is made of filler words only
     */
    public function required(string $folded, string $locale): array
    {
        $words = preg_split('/\s+/u', $folded, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $stop = config()->array('search.stopwords')[$locale] ?? [];
        $kept = array_values(array_filter($words, static fn (string $word): bool => ! in_array($word, (array) $stop, true)));

        return $kept === [] ? $words : $kept;
    }

    /**
     * @return list<string> the word as typed first, then the shorter forms it may stand for
     */
    public function of(string $word, string $locale): array
    {
        $forms = [$word];
        $minimum = max(2, config()->integer('search.stem_min_length'));
        $suffixes = (array) (config()->array('search.suffixes')[$locale] ?? []);

        foreach ($suffixes as $suffix) {
            $suffix = (string) $suffix;
            $length = strlen($word) - strlen($suffix);

            if ($length < $minimum + (strlen($suffix) === 1 ? 1 : 0) || ! str_ends_with($word, $suffix)) {
                continue;
            }

            $forms[] = substr($word, 0, $length);

            if (count($forms) >= self::FORMS) {
                break;
            }
        }

        return array_values(array_unique($forms));
    }
}
