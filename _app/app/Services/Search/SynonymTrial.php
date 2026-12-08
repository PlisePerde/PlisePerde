<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Models\SearchSynonymGroup;
use App\Services\Localization\Locales;
use Illuminate\Support\Facades\DB;

/**
 * What a synonym group does to the storefront search, and which of its words already belong to another group (BX-02).
 */
final readonly class SynonymTrial
{
    public function __construct(private ProductSearch $search, private SynonymGroups $groups, private Locales $locales) {}

    /**
     * @return list<array{term: string, alone: int, with: int}> results of each word typed in the storefront, without and with synonyms
     */
    public function results(SearchSynonymGroup $group): array
    {
        $locale = $group->locale ?? $this->locales->default()->code;

        return array_map(fn (string $term): array => [
            'term' => $term,
            'alone' => count($this->search->find($term, $locale, null, false)),
            'with' => count($this->search->find($term, $locale)),
        ], $this->groups->words($group));
    }

    /**
     * @param  list<string>  $folded
     * @return list<string> the words that another group already holds
     */
    public function taken(array $folded, ?int $groupId): array
    {
        return array_values(DB::table('search_synonym_terms')->whereIn('term_folded', $folded)
            ->when($groupId !== null, static fn ($query) => $query->where('search_synonym_group_id', '<>', $groupId))
            ->orderBy('term_folded')->orderBy('id')->get(['term', 'term_folded'])->unique('term_folded')->map(static fn (object $row): string => (string) ($row->term ?? $row->term_folded))->values()->all());
    }
}
