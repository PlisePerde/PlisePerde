<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Services\Localization\Locales;
use App\Services\Localization\TurkishText;
use App\Services\Pricing\BulkPriceScope;
use Illuminate\Support\Facades\DB;

/**
 * The choices of the bulk price selection form: categories, products, brands and option groups. A search reads the names in
 * every language, and a record without a name in the default language shows another language's name, never its internal id.
 */
final readonly class BulkPriceTargetOptions
{
    private const int LIMIT = 50;

    public function __construct(private Locales $locales, private TurkishText $text) {}

    /**
     * The categories that match a typed search, or the ones with the given ids (label of a saved choice).
     *
     * @param  array<int, int>|null  $ids
     * @return array<int, string>
     */
    public function categories(?string $search = null, ?array $ids = null): array
    {
        return $this->translated('categories', 'category_translations', 'category_id', $search, $ids);
    }

    /**
     * @param  array<int, int>|null  $ids
     * @return array<int, string>
     */
    public function products(?string $search = null, ?array $ids = null): array
    {
        return $this->translated('products', 'product_translations', 'product_id', $search, $ids);
    }

    /**
     * Brands spelled with another case count as one brand: only the first spelling is listed ({@see BulkPriceScope} matches the rest).
     *
     * @return array<string, string>
     */
    public function brands(): array
    {
        $seen = [];
        $brands = [];

        foreach (DB::table('products')->whereNotNull('brand')->distinct()->orderBy('brand')->pluck('brand') as $brand) {
            $label = trim((string) $brand);

            if ($label !== '' && ! isset($seen[$this->text->fold($label)])) {
                $seen[$this->text->fold($label)] = true;
                $brands[$label] = $label;
            }
        }

        return $brands;
    }

    /**
     * @return array<int, string>
     */
    public function optionGroups(): array
    {
        $locale = $this->locales->default()->code;

        return DB::table('option_groups as g')->leftJoin('option_group_translations as t', static function ($join) use ($locale): void {
            $join->on('t.option_group_id', '=', 'g.id')->where('t.locale', $locale);
        })->orderBy('g.sort_order')->orderBy('g.id')->get(['g.id', 'g.code_key', 't.name'])->mapWithKeys(static fn (object $row): array => [(int) $row->id => (string) ($row->name ?? $row->code_key)])->all();
    }

    /**
     * @param  array<int, int>|null  $ids
     * @return array<int, string>
     */
    private function translated(string $table, string $translations, string $foreignKey, ?string $search, ?array $ids): array
    {
        $query = DB::table($table.' as r')->orderBy('r.id')->limit(self::LIMIT);

        if ($ids !== null) {
            $query->whereIn('r.id', $ids);
        }

        if ($search !== null && trim($search) !== '') {
            $like = '%'.addcslashes(trim($search), '%_\\').'%';
            $query->whereExists(static fn ($match) => $match->selectRaw('1')->from($translations.' as s')->whereColumn('s.'.$foreignKey, 'r.id')->where('s.name', 'like', $like));
        }

        $rows = $query->get(['r.id', 'r.public_id']);
        $names = $this->names($translations, $foreignKey, $rows->pluck('id')->map(intval(...))->all());

        return $rows->mapWithKeys(static fn (object $row): array => [(int) $row->id => $names[(int) $row->id] ?? (string) $row->public_id])->all();
    }

    /**
     * The name in the default language, else the first name any language has.
     *
     * @param  array<int, int>  $ids
     * @return array<int, string>
     */
    private function names(string $translations, string $foreignKey, array $ids): array
    {
        $default = $this->locales->default()->code;
        $names = [];

        foreach (DB::table($translations)->whereIn($foreignKey, $ids)->orderBy('id')->get([$foreignKey, 'locale', 'name']) as $row) {
            $id = (int) $row->{$foreignKey};

            if (! isset($names[$id]) || $row->locale === $default) {
                $names[$id] = (string) $row->name;
            }
        }

        return $names;
    }
}
