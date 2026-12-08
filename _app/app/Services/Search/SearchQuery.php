<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Settings\SearchSettings;

/**
 * The one cut every search surface applies to what the visitor typed (ARA-57): at most `config('search.max_terms')` words
 * and at most `search.max_query_length` characters. Suggestions, results, the log and the spelling help all read it here.
 */
final readonly class SearchQuery
{
    public function __construct(private SearchSettings $settings) {}

    public function limited(string $query): string
    {
        $words = array_slice(preg_split('/\s+/u', trim($query), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, config()->integer('search.max_terms'));

        return trim(mb_substr(implode(' ', $words), 0, max(1, $this->settings->max_query_length)));
    }
}
