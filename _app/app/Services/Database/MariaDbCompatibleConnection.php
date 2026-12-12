<?php

declare(strict_types=1);

namespace App\Services\Database;

use Closure;
use Illuminate\Database\MariaDbConnection;

/**
 * The MariaDB connection of the live hosting (ADR-0795). The migrations and the schema contract name the MySQL 8 collations
 * `utf8mb4_0900_ai_ci` and `utf8mb4_0900_bin`, which MariaDB 10.6 does not know (error 1273). The same two names are swapped for
 * the MariaDB equivalents that `scripts/dump-to-mariadb.py` writes into the live dump, so a migration runs on MariaDB exactly as
 * the converted dump describes it, without rewriting a migration that already ran on MySQL. `ALTER TABLE ... DROP CHECK` is
 * MySQL only; `DROP CONSTRAINT` does the same on both engines. MariaDB has no index over an expression
 * (`((COALESCE(col, 0)))`): the index is built over a virtual generated column `ex_<col>` of the same expression, as in the
 * live dump. MariaDB wants both ends of a foreign key in one collation (MySQL does not), so a text column that is about to get a
 * foreign key takes the collation of the column it points at. `REGEXP_LIKE(col, pattern, 'c')` is the case sensitive `BINARY col REGEXP pattern`. `JSON_STORAGE_SIZE()` does not exist; a JSON column is LONGTEXT there, so `LENGTH()` limits the same bytes.
 *
 * Only schema statements (ALTER, CREATE, DROP) are rewritten, never a query that reads or writes rows.
 */
final class MariaDbCompatibleConnection extends MariaDbConnection
{
    /**
     * @var array<string, string> MySQL 8 collation => the MariaDB one the live dump uses
     */
    private const array COLLATIONS = [
        'utf8mb4_0900_ai_ci' => 'utf8mb4_unicode_ci',
        'utf8mb4_0900_bin' => 'utf8mb4_bin',
    ];

    /**
     * @param  string  $query
     * @param  array<int|string, mixed>  $bindings
     */
    protected function run($query, $bindings, Closure $callback)
    {
        if (preg_match('/^\s*(alter|create|drop)\s/i', $query) === 1) {
            $query = $this->forMariaDb($query);
        }

        return parent::run($query, $bindings, $callback);
    }

    private function forMariaDb(string $query): string
    {
        if (str_contains($query, 'utf8mb4_0900_')) {
            $query = strtr($query, self::COLLATIONS);
        }

        $query = (string) preg_replace('/\bDROP CHECK\b/i', 'DROP CONSTRAINT', $query);

        $query = (string) preg_replace('/\bJSON_STORAGE_SIZE\(/i', 'LENGTH(', $query);
        $query = (string) preg_replace("/\bREGEXP_LIKE\(\s*`?(\w+)`?\s*,\s*('[^']*')\s*,\s*'c'\s*\)/i", '(BINARY $1 REGEXP $2)', $query);

        $this->alignForeignKeyCollations($query);

        return $this->withoutExpressionKeys($query);
    }

    /**
     * Swaps every `(COALESCE(col, default))` key part of a CREATE INDEX for the virtual column that holds the same expression.
     */
    private function withoutExpressionKeys(string $query): string
    {
        if (preg_match('/^\s*CREATE\s+(?:UNIQUE\s+)?INDEX\s+\w+\s+ON\s+`?(\w+)`?\s*\(/i', $query, $table) !== 1) {
            return $query;
        }

        return (string) preg_replace_callback(
            "/\(\s*COALESCE\(\s*`?(\w+)`?\s*,\s*('[^']*'|\d+)\s*\)\s*\)/i",
            fn (array $part): string => $this->expressionColumn($table[1], $part[1], $part[2]),
            $query,
        );
    }

    private function expressionColumn(string $table, string $column, string $default): string
    {
        $name = 'ex_'.$column;
        $existing = $this->selectOne('select column_type as type from information_schema.columns where table_schema = database() and table_name = ? and column_name = ?', [$table, $column]);

        if ($existing !== null && $this->selectOne('select 1 as found from information_schema.columns where table_schema = database() and table_name = ? and column_name = ?', [$table, $name]) === null) {
            $this->statement("alter table `{$table}` add column `{$name}` {$existing->type} generated always as (coalesce(`{$column}`, {$default})) virtual");
        }

        return "`{$name}`";
    }

    private function alignForeignKeyCollations(string $query): void
    {
        $pattern = '/^\s*alter table `?(\w+)`? add constraint `?\w+`? foreign key \(([^)]*)\) references `?(\w+)`? \(([^)]*)\)/i';

        if (preg_match($pattern, $query, $fk) !== 1) {
            return;
        }

        $children = array_map(static fn (string $name): string => trim($name, ' `'), explode(',', $fk[2]));
        $parents = array_map(static fn (string $name): string => trim($name, ' `'), explode(',', $fk[4]));

        foreach ($children as $position => $column) {
            $this->alignColumnCollation($fk[1], $column, $fk[3], $parents[$position]);
        }
    }

    private function alignColumnCollation(string $table, string $column, string $parentTable, string $parentColumn): void
    {
        $sql = 'select column_type as type, is_nullable as nullable, column_default as fallback, collation_name as collation_name, extra as extra from information_schema.columns where table_schema = database() and table_name = ? and column_name = ?';
        $child = $this->selectOne($sql, [$table, $column]);
        $parent = $this->selectOne($sql, [$parentTable, $parentColumn]);

        if ($child === null || $parent === null || $child->collation_name === null || $child->collation_name === $parent->collation_name || str_contains((string) $child->extra, 'GENERATED')) {
            return;
        }

        $this->statement("alter table `{$table}` modify `{$column}` {$child->type} character set utf8mb4 collate {$parent->collation_name}".($child->nullable === 'YES' ? ' null' : ' not null').ColumnDefault::clause($child->fallback === null ? null : (string) $child->fallback));
    }
}
