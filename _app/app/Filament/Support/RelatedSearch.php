<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Table search over a value that lives in another table (an order number, a material code, a product title): the column shows
 * a looked-up value, so its search restricts the list's foreign key to the matching rows. `%`, `_` and the escape mark in the
 * typed text match literally.
 */
final class RelatedSearch
{
    /**
     * `WHERE <localColumn> IN (SELECT <key> FROM <table> WHERE <column> LIKE '%search%')`. Table and column names come from code only.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  literal-string  $column
     * @return Builder<TModel>
     */
    public static function apply(Builder $query, string $localColumn, string $table, string $column, string $search, string $key = 'id'): Builder
    {
        return $query->whereIn($localColumn, DB::table($table)->select($key)->whereRaw($column." like ? escape '!'", [self::pattern($search)]));
    }

    public static function pattern(string $search): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
    }
}
