<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Services\Localization\Locales;
use App\Services\Localization\TurkishText;
use Illuminate\Support\Facades\DB;

/**
 * Rewrites the folded search texts with the current folding rules (ARA-11). Only rows whose folded value changed are
 * written, so a second run changes nothing.
 */
final readonly class SearchReindexer
{
    /** @var list<string> */
    public const array TYPES = ['product', 'synonym'];

    private const int CHUNK = 500;

    public function __construct(private TurkishText $text, private Locales $locales) {}

    /**
     * @return int rows rewritten
     */
    public function run(string $type, ?string $locale = null): int
    {
        return $type === 'synonym' ? $this->synonyms($locale) : $this->products($locale);
    }

    private function products(?string $locale): int
    {
        $changed = 0;

        DB::table('product_translations')->when($locale !== null, static fn ($query) => $query->where('locale', $locale))->select(['id', 'locale', 'name', 'name_folded'])
            ->chunkById(self::CHUNK, function ($rows) use (&$changed): void {
                foreach ($rows as $row) {
                    $folded = mb_substr($this->text->fold((string) $row->name, (string) $row->locale), 0, 255);

                    if ($folded !== $row->name_folded) {
                        $changed += DB::table('product_translations')->where('id', $row->id)->update(['name_folded' => $folded]);
                    }
                }
            });

        return $changed;
    }

    private function synonyms(?string $locale): int
    {
        $changed = 0;
        $default = $this->locales->default()->code;
        $rows = DB::table('search_synonym_terms as t')->join('search_synonym_groups as g', 'g.id', '=', 't.search_synonym_group_id')
            ->when($locale !== null, static fn ($query) => $query->where('g.locale', $locale))
            ->orderBy('t.id')->get(['t.id', 't.search_synonym_group_id', 't.term_folded', 't.term', 'g.locale']);

        foreach ($rows as $row) {
            // Folded again from what the editor typed; an older row has only the folded form.
            $folded = mb_substr($this->text->fold((string) ($row->term ?? $row->term_folded), (string) ($row->locale ?? $default)), 0, 100);

            if ($folded === $row->term_folded) {
                continue;
            }

            // Folding can make two terms of a group equal or empty a term; the duplicate or empty one is removed.
            $duplicate = DB::table('search_synonym_terms')->where('search_synonym_group_id', $row->search_synonym_group_id)->where('term_folded', $folded)->where('id', '!=', $row->id)->exists();
            $changed += $folded === '' || $duplicate
                ? DB::table('search_synonym_terms')->where('id', $row->id)->delete()
                : DB::table('search_synonym_terms')->where('id', $row->id)->update(['term_folded' => $folded]);
        }

        return $changed;
    }
}
