<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Correlated subqueries a Filament list adds to its own query, so a column that shows a value of another table (an order
 * number, a customer name, a member count) comes with the row instead of costing one query per row (S3-04-014).
 * The subqueries read the table directly on purpose: they only fetch a display value of a row the list already authorised,
 * so no model scope (such as the customers-only scope) is needed or wanted here.
 */
final class RowLookup
{
    /**
     * `SELECT <column> FROM <table> WHERE <table>.id = <localTable>.<foreignKey> LIMIT 1`
     */
    public static function value(string $table, string $column, string $localTable, string $foreignKey): Builder
    {
        return DB::table($table)->select($column)->whereColumn($table.'.id', $localTable.'.'.$foreignKey)->limit(1);
    }

    /**
     * The translated <column> of the related row in one locale: `SELECT <column> FROM <table> WHERE <table>.<foreignKey> = <localTable>.<localKey> AND locale = ?`
     */
    public static function translated(string $table, string $column, string $foreignKey, string $localTable, string $localKey, string $locale): Builder
    {
        return DB::table($table)->select($column)->whereColumn($table.'.'.$foreignKey, $localTable.'.'.$localKey)->where($table.'.locale', $locale)->limit(1);
    }

    /**
     * `SELECT COUNT(*) FROM <table> WHERE <table>.<foreignKey> = <localTable>.id`
     */
    public static function count(string $table, string $foreignKey, string $localTable): Builder
    {
        return DB::table($table)->selectRaw('COUNT(*)')->whereColumn($table.'.'.$foreignKey, $localTable.'.id');
    }
}
