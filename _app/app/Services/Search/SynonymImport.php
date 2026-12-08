<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Models\SearchSynonymGroup;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Imports\SheetFile;
use App\Services\Localization\Locales;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

/**
 * Many synonym groups from a file (BX-03): `locale` (empty = every language), `direction` (two_way or one_way), `source`
 * (one-way only), `terms` (separated by `|`) and `active` (1 or 0, empty = 1). A one-way row replaces the group with the same
 * source word; a two-way row replaces the group that shares a word with it. One bad line and nothing is written.
 */
final readonly class SynonymImport
{
    private const string TWO_WAY = 'two_way';

    private const string ONE_WAY = 'one_way';

    private const string SEPARATOR = '|';

    public function __construct(private SheetFile $file, private SynonymGroups $groups, private Locales $locales, private AuditLogger $audit) {}

    /**
     * @return array{errors: list<array{line: int, code: string}>, new: int, changed: int, same: int, rows: list<array{group: int|null, locale: string|null, source: string|null, terms: list<string>, active: bool, unchanged: bool}>}
     */
    public function read(string $path, string $extension): array
    {
        $sheet = $this->file->read($path, $extension, ['direction', 'terms']);
        $result = ['errors' => $sheet['error'] === null ? [] : [['line' => 1, 'code' => $sheet['error']]], 'new' => 0, 'changed' => 0, 'same' => 0, 'rows' => []];
        $seen = [];

        foreach ($sheet['rows'] as $line => $row) {
            $parsed = $this->parse($row);

            if (is_string($parsed)) {
                $result['errors'][] = ['line' => $line, 'code' => $parsed];

                continue;
            }

            $keys = $this->keys($parsed);
            $existing = $this->existing($parsed, $keys);

            if (array_intersect_key($seen, array_flip($keys)) !== [] || ($existing !== [] && isset($seen['group:'.$existing[0]]))) {
                $result['errors'][] = ['line' => $line, 'code' => 'synonym_twice'];

                continue;
            }

            if (count($existing) > 1) {
                $result['errors'][] = ['line' => $line, 'code' => 'synonym_ambiguous'];

                continue;
            }

            $seen += array_fill_keys([...$keys, ...array_map(static fn (int $id): string => 'group:'.$id, $existing)], true);
            $group = $existing[0] ?? null;
            $unchanged = $group !== null && $this->isSame($group, $parsed);
            $result[$group === null ? 'new' : ($unchanged ? 'same' : 'changed')]++;
            $result['rows'][] = ['group' => $group, 'unchanged' => $unchanged] + $parsed;
        }

        return $result;
    }

    /**
     * @return array{written: int, errors: list<array{line: int, code: string}>}
     */
    public function apply(string $path, string $extension, ?Authenticatable $actor): array
    {
        return DB::transaction(function () use ($path, $extension, $actor): array {
            $read = $this->read($path, $extension);

            if ($read['errors'] !== []) {
                return ['written' => 0, 'errors' => $read['errors']];
            }

            $written = 0;

            foreach ($read['rows'] as $row) {
                if ($row['unchanged']) {
                    continue;
                }

                $group = $row['group'] === null ? new SearchSynonymGroup : SearchSynonymGroup::query()->lockForUpdate()->findOrFail($row['group']);
                $group->fill(['locale' => $row['locale'], 'is_active' => $row['active']])->save();
                $this->groups->save($group, $row['terms'], $row['source']);
                $written++;
            }

            if ($written > 0) {
                $this->audit->record('search', 'synonyms_imported', 'Search synonyms imported', ['written' => $written, 'new' => $read['new'], 'changed' => $read['changed']], null, $actor instanceof User ? $actor : null);
            }

            return ['written' => $written, 'errors' => []];
        });
    }

    /**
     * @param  array<string, string>  $row
     * @return array{locale: string|null, source: string|null, terms: list<string>, active: bool}|string the row, or what is wrong with it
     */
    private function parse(array $row): array|string
    {
        $locale = trim($row['locale'] ?? '');
        $direction = trim($row['direction']);
        $active = trim($row['active'] ?? '');
        $source = $direction === self::ONE_WAY ? trim($row['source'] ?? '') : null;
        $terms = array_values(array_filter(array_map(trim(...), explode(self::SEPARATOR, $row['terms'])), static fn (string $term): bool => $term !== ''));

        return match (true) {
            $locale !== '' && ! in_array($locale, $this->locales->codes(), true) => 'synonym_locale',
            ! in_array($direction, [self::TWO_WAY, self::ONE_WAY], true) => 'synonym_direction',
            ! in_array($active, ['', '0', '1'], true) => 'synonym_active',
            $source === '' => 'synonym_source',
            ! $this->groups->isMeaningful($terms, $source, $locale === '' ? null : $locale) => 'synonym_terms',
            default => ['locale' => $locale === '' ? null : $locale, 'source' => $source, 'terms' => $terms, 'active' => $active !== '0'],
        };
    }

    /**
     * What makes two rows speak of the same group: the language, the direction and the source word, or any shared word.
     *
     * @param  array{locale: string|null, source: string|null, terms: list<string>, active: bool}  $row
     * @return list<string>
     */
    private function keys(array $row): array
    {
        $words = $this->groups->foldedTerms($row['source'] === null ? $row['terms'] : [$row['source']], $row['locale']);
        $prefix = ($row['locale'] ?? '*').':'.($row['source'] === null ? self::TWO_WAY : self::ONE_WAY).':';

        return array_map(static fn (string $word): string => $prefix.$word, $words);
    }

    /**
     * @param  array{locale: string|null, source: string|null, terms: list<string>, active: bool}  $row
     * @param  list<string>  $keys
     * @return list<int>
     */
    private function existing(array $row, array $keys): array
    {
        $words = array_map(static fn (string $key): string => explode(':', $key, 3)[2], $keys);
        $oneWay = $row['source'] !== null;

        return array_values(DB::table('search_synonym_terms as t')->join('search_synonym_groups as g', 'g.id', '=', 't.search_synonym_group_id')
            ->whereIn('t.term_folded', $words)->where('g.is_one_way', $oneWay)
            ->when($oneWay, static fn ($query) => $query->where('t.is_source', true))
            ->when($row['locale'] === null, static fn ($query) => $query->whereNull('g.locale'), static fn ($query) => $query->where('g.locale', $row['locale']))
            ->orderBy('g.id')->distinct()->pluck('g.id')->map(static fn (mixed $id): int => (int) $id)->all());
    }

    /**
     * @param  array{locale: string|null, source: string|null, terms: list<string>, active: bool}  $row
     */
    private function isSame(int $groupId, array $row): bool
    {
        $group = SearchSynonymGroup::query()->findOrFail($groupId);
        $wanted = array_values(($row['source'] === null ? [] : $this->groups->spellings([$row['source']], $row['locale'])) + $this->groups->spellings($row['terms'], $row['locale']));
        $stored = $this->groups->words($group);
        sort($wanted);
        sort($stored);

        return $group->is_active === $row['active'] && $wanted === $stored;
    }
}
