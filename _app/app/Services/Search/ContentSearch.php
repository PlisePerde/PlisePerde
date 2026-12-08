<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Services\Localization\TurkishText;
use App\Settings\SearchSettings;

/**
 * Everything a query finds besides products: categories, pages (with the localized shop pages), blog posts, questions and
 * published legal texts, each group ordered by relevance (ARA-04, ARA-13). The same word, synonym and ending rules as for
 * products apply; the content types the panel switched off are left out.
 */
final readonly class ContentSearch
{
    public function __construct(
        private SearchCorpus $corpus,
        private TextMatcher $matcher,
        private SynonymExpander $synonyms,
        private SearchQuery $queries,
        private TurkishText $text,
        private SearchSettings $settings,
    ) {}

    /**
     * @return array<string, list<array{name: string, url: string}>> group => matches, best first; empty groups are left out
     */
    public function find(string $query, string $locale): array
    {
        $folded = $this->text->fold($this->queries->limited($query), $locale);

        if ($folded === '' || mb_strlen(trim($query)) < $this->settings->suggest_min_chars) {
            return [];
        }

        $plan = $this->matcher->plan($this->synonyms->expand($folded, $locale), $locale);
        // A lone word of one or two letters only looks at the start of a title (ARA-14).
        $prefix = ! str_contains($folded, ' ') && strlen($folded) < ProductSearch::INDEXABLE_WORD_LENGTH ? $folded : null;
        $content = $this->corpus->in($locale)['content'];
        $groups = [];

        foreach (SearchCorpus::TYPES as $type) {
            if (! in_array($type, $this->settings->content_types, true)) {
                continue;
            }

            foreach ($content[$type] ?? [] as $document) {
                $score = $prefix === null ? $this->matcher->score($plan, $document['fields']) : (int) str_starts_with($document['fields']['title'], $prefix);

                if ($score > 0) {
                    $groups[$type === 'store' ? 'pages' : $type][] = ['name' => $document['name'], 'url' => $document['url'], 'score' => $score];
                }
            }
        }

        $found = [];

        foreach (SearchCorpus::GROUPS as $group) {
            $items = $groups[$group] ?? [];
            usort($items, fn (array $a, array $b): int => ($b['score'] <=> $a['score']) ?: $this->text->compare($a['name'], $b['name'], $locale));

            if ($items !== []) {
                $found[$group] = array_map(static fn (array $item): array => ['name' => $item['name'], 'url' => $item['url']], $items);
            }
        }

        return $found;
    }

    /**
     * @param  array<string, list<mixed>>  $groups
     */
    public static function count(array $groups): int
    {
        return array_sum(array_map(count(...), $groups));
    }
}
