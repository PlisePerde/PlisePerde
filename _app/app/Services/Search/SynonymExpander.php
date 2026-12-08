<?php

declare(strict_types=1);

namespace App\Services\Search;

use Illuminate\Support\Facades\DB;

/**
 * Adds the synonyms of a folded search query (ARA-24, ARA-25): the active groups of the request's language are read first,
 * then the groups for all languages. A group that holds the whole query contributes its terms; otherwise a group that holds
 * one word or run of words of the query offers the query with that part swapped. Expansion is one level deep, so two groups never chain.
 * The typed query stays first so it keeps its own rank. A one-way group widens only from its source word (BX-03).
 */
final readonly class SynonymExpander
{
    private const int LIMIT = 20;

    private const int PHRASE_WORDS = 4;

    /**
     * @return list<string>
     */
    public function expand(string $folded, string $locale): array
    {
        $keys = $this->phrases($folded);
        $groups = DB::table('search_synonym_terms as t')->join('search_synonym_groups as g', 'g.id', '=', 't.search_synonym_group_id')
            ->whereIn('t.term_folded', $keys)->where('g.is_active', true)
            // In a one-way group only the source word brings the others along.
            ->where(static function ($query): void {
                $query->where('g.is_one_way', false)->orWhere('t.is_source', true);
            })
            ->where(static function ($query) use ($locale): void {
                $query->whereNull('g.locale')->orWhere('g.locale', $locale);
            })
            // The language's own groups come before the general ones (ARA-24).
            ->orderByRaw('CASE WHEN g.locale IS NULL THEN 1 ELSE 0 END')->orderBy('g.id')
            ->get(['g.id as group_id', 't.term_folded']);
        $terms = [$folded];

        if ($groups->isEmpty()) {
            return $terms;
        }

        $members = [];

        foreach (DB::table('search_synonym_terms')->whereIn('search_synonym_group_id', $groups->pluck('group_id')->unique()->all())->orderBy('id')->get(['search_synonym_group_id', 'term_folded']) as $row) {
            $members[(int) $row->search_synonym_group_id][] = (string) $row->term_folded;
        }

        foreach ($groups as $group) {
            $matched = (string) $group->term_folded;

            foreach ($members[(int) $group->group_id] ?? [] as $synonym) {
                $variant = $matched === $folded ? $synonym : $this->swap($folded, $matched, $synonym);

                if (! in_array($variant, $terms, true)) {
                    $terms[] = $variant;
                }
            }
        }

        return array_slice($terms, 0, self::LIMIT);
    }

    /**
     * The query, its words and the runs of neighbouring words, so a synonym of several words ("nid d abeille") is also found
     * inside a longer query.
     *
     * @return list<string>
     */
    private function phrases(string $folded): array
    {
        $words = preg_split('/\s+/u', $folded, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $phrases = [$folded];

        for ($length = 1; $length <= min(self::PHRASE_WORDS, count($words)); $length++) {
            for ($start = 0; $start + $length <= count($words); $start++) {
                $phrases[] = implode(' ', array_slice($words, $start, $length));
            }
        }

        return array_values(array_unique($phrases));
    }

    private function swap(string $query, string $phrase, string $replacement): string
    {
        return trim(str_replace(' '.$phrase.' ', ' '.$replacement.' ', ' '.$query.' '));
    }
}
