<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Services\Localization\Locales;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Search-as-you-type option lists of the catalogue for Filament selects: names come from the default-language translation
 * (or the record's own key when it has none), at most `panel_limits.offers.search_limit` rows are read, and the chosen value
 * alone is looked up for its label, so a large catalogue is never loaded whole.
 */
final class CatalogOptions
{
    /**
     * @param  Closure(Builder): mixed|null  $scope  narrows the products that can be picked
     * @return array<int, string>
     */
    public static function products(string $search, ?Closure $scope = null): array
    {
        return self::translated('products', 'product_translations', 'product_id', 'products.id', $search, $scope);
    }

    public static function productLabel(mixed $id): ?string
    {
        return self::translatedLabel('products', 'product_translations', 'product_id', 'products.id', $id);
    }

    /**
     * @return array<int, string>
     */
    public static function categories(string $search): array
    {
        return self::translated('categories', 'category_translations', 'category_id', 'categories.id', $search);
    }

    public static function categoryLabel(mixed $id): ?string
    {
        return self::translatedLabel('categories', 'category_translations', 'category_id', 'categories.id', $id);
    }

    /**
     * Option values (a colour, a fabric); the value key is shown when the option has no name.
     *
     * @return array<int, string>
     */
    public static function optionValues(string $search): array
    {
        return self::translated('options', 'option_translations', 'option_id', 'options.value_key', $search);
    }

    public static function optionValueLabel(mixed $id): ?string
    {
        return self::translatedLabel('options', 'option_translations', 'option_id', 'options.value_key', $id);
    }

    /**
     * Active materials by name or code.
     *
     * @return array<int, string>
     */
    public static function materials(string $search): array
    {
        $pattern = RelatedSearch::pattern($search);

        return DB::table('materials')->where('is_active', true)
            ->where(static fn (Builder $query): Builder => $query->whereRaw("name like ? escape '!'", [$pattern])->orWhereRaw("code_key like ? escape '!'", [$pattern]))
            ->orderBy('code_key')->limit(self::limit())->pluck('name', 'id')->map(strval(...))->all();
    }

    /**
     * The materials a supplier sells (the ones with a price in its list), written "CODE · Name", so an order cannot pick what the supplier
     * has no price for; without a supplier every active material is offered.
     *
     * @return array<int, string>
     */
    public static function purchasable(?int $supplierId, string $search): array
    {
        $pattern = RelatedSearch::pattern($search);

        return DB::table('materials')->where('materials.is_active', true)
            ->when($supplierId !== null, static fn (Builder $query): Builder => $query->whereIn('materials.id', DB::table('supplier_materials')->where('supplier_id', $supplierId)->select('material_id')))
            ->where(static fn (Builder $query): Builder => $query->whereRaw("materials.name like ? escape '!'", [$pattern])->orWhereRaw("materials.code_key like ? escape '!'", [$pattern]))
            ->orderBy('materials.code_key')->limit(self::limit())->get(['materials.id', 'materials.code_key', 'materials.name'])
            ->mapWithKeys(static fn (stdClass $row): array => [(int) $row->id => $row->code_key.' · '.$row->name])->all();
    }

    public static function purchasableLabel(mixed $id): ?string
    {
        $row = is_int($id) || is_string($id) ? DB::table('materials')->where('id', $id)->first(['code_key', 'name']) : null;

        return $row === null ? null : $row->code_key.' · '.$row->name;
    }

    public static function materialLabel(mixed $id): ?string
    {
        $name = is_int($id) || is_string($id) ? DB::table('materials')->where('id', $id)->value('name') : null;

        return is_string($name) ? $name : null;
    }

    /**
     * @param  literal-string  $translations
     * @param  literal-string  $fallback  the column shown when the record has no translated name
     * @param  Closure(Builder): mixed|null  $scope
     * @return array<int, string>
     */
    private static function translated(string $table, string $translations, string $foreignKey, string $fallback, string $search, ?Closure $scope = null): array
    {
        $pattern = RelatedSearch::pattern($search);
        $query = self::joined($table, $translations, $foreignKey)
            ->where(static fn (Builder $match): Builder => $match->whereRaw($translations.".name like ? escape '!'", [$pattern])->orWhereRaw($fallback." like ? escape '!'", [$pattern]));

        if ($scope instanceof Closure) {
            $scope($query);
        }

        return $query->orderBy($translations.'.name')->orderBy($table.'.id')->limit(self::limit())->get([$table.'.id', $translations.'.name', DB::raw($fallback.' as fallback')])
            ->mapWithKeys(static fn (stdClass $row): array => [(int) $row->id => self::name($row)])->all();
    }

    /**
     * @param  literal-string  $translations
     * @param  literal-string  $fallback
     */
    private static function translatedLabel(string $table, string $translations, string $foreignKey, string $fallback, mixed $id): ?string
    {
        if (! is_int($id) && ! is_string($id)) {
            return null;
        }

        $row = self::joined($table, $translations, $foreignKey)->where($table.'.id', $id)->first([$table.'.id', $translations.'.name', DB::raw($fallback.' as fallback')]);

        return $row === null ? null : self::name($row);
    }

    private static function joined(string $table, string $translations, string $foreignKey): Builder
    {
        $locale = app(Locales::class)->default()->code;

        return DB::table($table)->leftJoin($translations, static function (JoinClause $join) use ($table, $translations, $foreignKey, $locale): void {
            $join->on($translations.'.'.$foreignKey, '=', $table.'.id')->where($translations.'.locale', $locale);
        });
    }

    private static function name(stdClass $row): string
    {
        return is_string($row->name) ? $row->name : (is_string($row->fallback) ? $row->fallback : '#'.$row->id);
    }

    private static function limit(): int
    {
        return config()->integer('panel_limits.offers.search_limit');
    }
}
