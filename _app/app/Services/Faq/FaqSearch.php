<?php

declare(strict_types=1);

namespace App\Services\Faq;

use App\Services\Localization\TurkishText;
use App\Services\Search\SearchQuery;
use App\Services\Search\SynonymExpander;
use App\Services\Search\TextMatcher;
use App\Settings\SearchSettings;

/**
 * Searches every question and answer of the site (spec 097) with the shop search's own rules: folded Turkish letters, synonyms,
 * word endings, and a question that matches weighing more than an answer that does. The best answers come first.
 */
final readonly class FaqSearch
{
    public function __construct(
        private FaqCorpus $corpus,
        private TextMatcher $matcher,
        private SynonymExpander $synonyms,
        private SearchQuery $queries,
        private TurkishText $text,
        private SearchSettings $settings,
    ) {}

    /**
     * Whether the query is long enough to search at all; a shorter one shows the page's own questions.
     */
    public function searchable(string $query): bool
    {
        return mb_strlen(trim($query)) >= $this->settings->suggest_min_chars;
    }

    /**
     * @return list<array{question: string, answer: string, page: string, url: string}> best first, at most `faq.search_results`
     */
    public function find(string $query, string $locale): array
    {
        $folded = $this->text->fold($this->queries->limited($query), $locale);

        if ($folded === '' || ! $this->searchable($query)) {
            return [];
        }

        $plan = $this->matcher->plan($this->synonyms->expand($folded, $locale), $locale);
        $found = [];

        foreach ($this->corpus->in($locale) as $entry) {
            $score = $this->matcher->score($plan, $entry['fields']);

            if ($score > 0) {
                $found[] = ['score' => $score, 'entry' => $entry];
            }
        }

        usort($found, fn (array $a, array $b): int => ($b['score'] <=> $a['score']) ?: $this->text->compare($a['entry']['question'], $b['entry']['question'], $locale));

        return array_map(static fn (array $hit): array => [
            'question' => $hit['entry']['question'],
            'answer' => $hit['entry']['answer'],
            'page' => $hit['entry']['page'],
            'url' => $hit['entry']['url'],
        ], array_slice($found, 0, config()->integer('faq.search_results')));
    }
}
