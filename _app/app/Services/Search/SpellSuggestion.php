<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Services\Cache\FailSoftCache;
use App\Services\Localization\TurkishText;
use App\Settings\SearchSettings;
use Illuminate\Support\Facades\DB;

/**
 * "Did you mean" (ARA-19…ARA-21): every word of the query that the shop's own vocabulary (product names and synonym terms
 * of the language) does not hold is replaced by the closest vocabulary word within `search.typo_max_distance` edits; between
 * equally close words the more frequent one wins. The vocabulary is never a dictionary, so only things the shop sells are
 * suggested.
 */
final readonly class SpellSuggestion
{
    /** Shorter words are left alone: one edit on two letters turns them into any other word. */
    private const int MIN_LENGTH = 3;

    private const int SHORT_WORD_LENGTH = 4;

    private const int VOCABULARY_SECONDS = 300;

    public function __construct(private TurkishText $text, private SearchSettings $settings, private SearchQuery $queries, private SearchCorpus $corpus, private WordForms $forms) {}

    /**
     * @return string|null the folded, corrected query, or null when no word could be corrected
     */
    public function suggest(string $query, string $locale): ?string
    {
        $folded = $this->text->fold($this->queries->limited($query), $locale);

        if ($folded === '') {
            return null;
        }

        $vocabulary = $this->vocabulary($locale);
        $content = $this->contentVocabulary($locale);
        $changed = false;
        $words = [];

        foreach (explode(' ', $folded) as $word) {
            $known = array_any($this->forms->of($word, $locale), static fn (string $form): bool => isset($vocabulary[$form]) || isset($content[$form]));
            // The words of product names and synonym terms are preferred; the rest of the site's words come after them.
            $replacement = $known ? null : ($this->closest($word, $vocabulary) ?? $this->closest($word, $content));
            $changed = $changed || $replacement !== null;
            $words[] = $replacement ?? $word;
        }

        return $changed ? implode(' ', $words) : null;
    }

    /**
     * The corrected query as the shop writes it: each folded word gets its own spelling back ("isi" shows as "ısı"), because the
     * folded form is an index detail and not a word of the language. A word the vocabulary does not know stays as it is.
     */
    public function display(string $folded, string $locale): string
    {
        $spellings = $this->spellings($locale);

        return implode(' ', array_map(static fn (string $word): string => $spellings[$word] ?? $word, explode(' ', $folded)));
    }

    /**
     * @param  array<array-key, int>  $vocabulary  word => how often it appears
     */
    private function closest(string $word, array $vocabulary): ?string
    {
        $limit = $this->maxDistance($word);

        if (mb_strlen($word) < self::MIN_LENGTH || $limit < 1) {
            return null;
        }

        $best = null;
        $bestDistance = $limit;
        $bestFrequency = 0;

        foreach ($vocabulary as $candidate => $frequency) {
            // A numeric word ("40") comes back from the array as an integer key.
            $candidate = (string) $candidate;

            if (abs(strlen($candidate) - strlen($word)) > $limit) {
                continue;
            }

            $distance = levenshtein($word, $candidate);

            // Within the limit the fewer edits win; between equally close words the more frequent one (ARA-21).
            if ($distance < $bestDistance || ($distance === $bestDistance && ($best === null || $frequency > $bestFrequency))) {
                $best = $candidate;
                $bestDistance = $distance;
                $bestFrequency = $frequency;
            }
        }

        return $best;
    }

    private function maxDistance(string $word): int
    {
        $short = mb_strlen($word) <= self::SHORT_WORD_LENGTH;
        $value = $this->settings->typo_max_distance[$short ? 'up_to_4_chars' : 'other'] ?? null;

        return is_numeric($value) ? max(0, (int) $value) : ($short ? 1 : 2);
    }

    /**
     * @return array<array-key, int> word => frequency
     */
    private function vocabulary(string $locale): array
    {
        $key = 'search-vocabulary:'.$locale.':'.(int) DB::table('product_translations')->where('locale', $locale)->max('id').':'.(int) DB::table('search_synonym_terms')->max('id');

        return app(FailSoftCache::class)->remember($key, self::VOCABULARY_SECONDS, function () use ($locale): array {
            $words = [];
            $sources = [
                DB::table('product_translations')->where('locale', $locale)->where('is_ready', true)->pluck('name_folded'),
                DB::table('search_synonym_terms as t')->join('search_synonym_groups as g', 'g.id', '=', 't.search_synonym_group_id')->where('g.is_active', true)->where(static fn ($query) => $query->whereNull('g.locale')->orWhere('g.locale', $locale))->pluck('t.term_folded'),
            ];

            foreach ($sources as $texts) {
                foreach ($texts as $text) {
                    foreach (preg_split('/\s+/u', (string) $text, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
                        if (mb_strlen($word) >= self::MIN_LENGTH) {
                            $words[$word] = ($words[$word] ?? 0) + 1;
                        }
                    }
                }
            }

            return $words;
        });
    }

    /**
     * The words of the other searched texts: category names, pages, questions, legal texts and product details.
     *
     * @return array<array-key, int> word => frequency
     */
    private function contentVocabulary(string $locale): array
    {
        return app(FailSoftCache::class)->remember('search-content-vocabulary:'.$locale.':'.$this->corpus->version(), self::VOCABULARY_SECONDS, function () use ($locale): array {
            $corpus = $this->corpus->in($locale);
            $words = [];

            foreach ([...array_values($corpus['products']), ...array_merge(...array_values($corpus['content']))] as $document) {
                foreach (preg_split('/\s+/u', implode(' ', $document['fields']), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
                    if (mb_strlen($word) >= self::MIN_LENGTH) {
                        $words[$word] = ($words[$word] ?? 0) + 1;
                    }
                }
            }

            return $words;
        });
    }

    /**
     * @return array<array-key, string> folded word => the lower-case word as it is written in product names and synonym terms
     */
    private function spellings(string $locale): array
    {
        $key = 'search-spellings:'.$locale.':'.(int) DB::table('product_translations')->where('locale', $locale)->max('id').':'.(int) DB::table('search_synonym_terms')->max('id');

        return app(FailSoftCache::class)->remember($key, self::VOCABULARY_SECONDS, function () use ($locale): array {
            $spellings = [];
            $sources = [
                DB::table('product_translations')->where('locale', $locale)->where('is_ready', true)->pluck('name'),
                DB::table('category_translations')->where('locale', $locale)->where('is_ready', true)->pluck('name'),
                DB::table('page_translations')->where('locale', $locale)->where('is_ready', true)->pluck('title'),
                DB::table('search_synonym_terms as t')->join('search_synonym_groups as g', 'g.id', '=', 't.search_synonym_group_id')->where('g.is_active', true)->where(static fn ($query) => $query->whereNull('g.locale')->orWhere('g.locale', $locale))->pluck('t.term'),
            ];

            foreach ($sources as $texts) {
                foreach ($texts as $text) {
                    foreach (preg_split('/\s+/u', $this->text->lower((string) $text, $locale), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
                        $spellings[$this->text->fold($word, $locale)] ??= $word;
                    }
                }
            }

            return $spellings;
        });
    }
}
