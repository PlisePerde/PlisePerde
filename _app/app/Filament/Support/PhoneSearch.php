<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Finds a stored E.164 number however the caller's number is typed: spaces, brackets, a leading zero or country prefix do
 * not matter, only the digits do. Short digit runs match nothing, so a house number in the search box lists nobody.
 */
final class PhoneSearch
{
    private const int MIN_DIGITS = 7;

    public static function digits(string $search): ?string
    {
        $digits = ltrim((string) preg_replace('/\D+/', '', $search), '0');

        return strlen($digits) >= self::MIN_DIGITS && preg_match('/^[\d\s()+.\/-]+$/', trim($search)) === 1 ? $digits : null;
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function apply(Builder $query, string $search, string $column = 'phone'): Builder
    {
        $digits = self::digits($search);

        return $digits === null ? $query->whereRaw('1 = 0') : $query->whereLike($column, '%'.$digits.'%');
    }
}
