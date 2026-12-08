<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Models\SearchSynonymGroup;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\Locales;
use App\Services\Localization\TurkishText;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

/**
 * Writes a synonym group. Each word keeps the spelling the editor typed (BX-01) and, beside it, the form folded the way
 * product names are, which is what the search compares (T-4.5.02). Words are de-duplicated after folding. A two-way group needs
 * two different words; a one-way group needs a source word and at least one other word it widens to (BX-03).
 */
final readonly class SynonymGroups
{
    private const int TERM_LENGTH = 100;

    public function __construct(private TurkishText $text, private Locales $locales) {}

    /**
     * @param  array<array-key, mixed>  $terms
     * @return list<string> the folded, de-duplicated, non-empty terms
     */
    public function foldedTerms(array $terms, ?string $locale): array
    {
        return array_keys($this->spellings($terms, $locale));
    }

    /**
     * @param  array<array-key, mixed>  $terms
     * @return array<string, string> folded form => the first spelling typed for it
     */
    public function spellings(array $terms, ?string $locale): array
    {
        $code = $locale ?? $this->locales->default()->code;
        $spellings = [];

        foreach ($terms as $term) {
            if (! is_string($term)) {
                continue;
            }

            $typed = mb_substr(trim($term), 0, self::TERM_LENGTH);
            $folded = mb_substr($this->text->fold($typed, $code), 0, self::TERM_LENGTH);

            if ($folded !== '' && ! array_key_exists($folded, $spellings)) {
                $spellings[$folded] = $typed;
            }
        }

        return $spellings;
    }

    /**
     * Whether the words make a group that can widen a search.
     *
     * @param  array<array-key, mixed>  $terms
     * @param  string|null  $source  the source word of a one-way group, null for a two-way group
     */
    public function isMeaningful(array $terms, ?string $source, ?string $locale): bool
    {
        if ($source === null) {
            return count($this->spellings($terms, $locale)) >= 2;
        }

        $from = $this->foldedTerms([$source], $locale);

        return $from !== [] && array_diff($this->foldedTerms($terms, $locale), $from) !== [];
    }

    /**
     * @param  array<array-key, mixed>  $terms  for a one-way group, the words the source widens to
     * @param  string|null  $source  the source word of a one-way group
     * @return list<string> the words that were stored, as typed
     */
    public function save(SearchSynonymGroup $group, array $terms, ?string $source = null): array
    {
        $oneWay = $source !== null;
        $from = $oneWay ? $this->spellings([$source], $group->locale) : [];
        $words = $from + $this->spellings($terms, $group->locale);

        DB::transaction(static function () use ($group, $words, $from, $oneWay): void {
            DB::table('search_synonym_terms')->where('search_synonym_group_id', $group->id)->delete();

            foreach ($words as $folded => $typed) {
                DB::table('search_synonym_terms')->insert(['search_synonym_group_id' => $group->id, 'term_folded' => (string) $folded, 'term' => $typed, 'is_source' => $oneWay && array_key_exists($folded, $from)]);
            }

            DB::table('search_synonym_groups')->where('id', $group->id)->update(['is_one_way' => $oneWay]);
        });

        $group->setAttribute('is_one_way', $oneWay)->syncOriginalAttribute('is_one_way');

        return array_values($words);
    }

    /**
     * A new group with its terms and audit record.
     *
     * @param  array<string, mixed>  $data  form data: locale, is_active, is_one_way, source_term, terms
     */
    public function create(array $data, ?Authenticatable $actor): SearchSynonymGroup
    {
        return DB::transaction(function () use ($data, $actor): SearchSynonymGroup {
            $group = SearchSynonymGroup::query()->create(['locale' => $data['locale'] ?: null, 'is_active' => (bool) ($data['is_active'] ?? true)]);
            $this->audited('synonym_group_created', 'Search synonym group created', $group, $this->save($group, (array) $data['terms'], $this->sourceIn($data)), $actor);

            return $group;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(SearchSynonymGroup $group, array $data, ?Authenticatable $actor): void
    {
        DB::transaction(function () use ($group, $data, $actor): void {
            $group->update(['locale' => $data['locale'] ?: null, 'is_active' => (bool) ($data['is_active'] ?? true)]);
            $this->audited('synonym_group_updated', 'Search synonym group updated', $group, $this->save($group, (array) $data['terms'], $this->sourceIn($data)), $actor);
        });
    }

    /**
     * The words of the group as typed, without the source word of a one-way group.
     *
     * @return list<string>
     */
    public function terms(SearchSynonymGroup $group): array
    {
        return array_values(array_map(static fn (object $row): string => (string) ($row->term ?? $row->term_folded), array_filter($this->rows($group), static fn (object $row): bool => ! (bool) $row->is_source)));
    }

    /**
     * Every word as typed, the source word first.
     *
     * @return list<string>
     */
    public function words(SearchSynonymGroup $group): array
    {
        $source = $this->sourceTerm($group);

        return [...($source === null ? [] : [$source]), ...$this->terms($group)];
    }

    public function sourceTerm(SearchSynonymGroup $group): ?string
    {
        $source = array_find($this->rows($group), static fn (object $row): bool => (bool) $row->is_source);

        return $source === null ? null : (string) ($source->term ?? $source->term_folded);
    }

    /**
     * The group as one line: "source → words" for a one-way group, otherwise the words.
     */
    public function label(SearchSynonymGroup $group): string
    {
        $source = $this->sourceTerm($group);
        $words = implode(', ', $this->terms($group));

        return $source === null ? $words : $source.' → '.$words;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function sourceIn(array $data): ?string
    {
        return (bool) ($data['is_one_way'] ?? false) ? (string) ($data['source_term'] ?? '') : null;
    }

    /**
     * @return array<array-key, \stdClass>
     */
    private function rows(SearchSynonymGroup $group): array
    {
        return DB::table('search_synonym_terms')->where('search_synonym_group_id', $group->id)->orderBy('id')->get(['term', 'term_folded', 'is_source'])->all();
    }

    /**
     * @param  list<string>  $terms
     */
    private function audited(string $event, string $description, SearchSynonymGroup $group, array $terms, ?Authenticatable $actor): void
    {
        app(AuditLogger::class)->record('search', $event, $description, ['terms' => $terms, 'locale' => $group->locale, 'one_way' => (bool) $group->getAttribute('is_one_way')], $group, $actor instanceof User ? $actor : null);
    }
}
