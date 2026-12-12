<?php

declare(strict_types=1);

namespace App\Services\Database;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;

/**
 * Creates a table with named CHECK constraints on both engines (MIG-05, MIG-08).
 * MySQL adds them with ALTER TABLE; SQLite cannot, so they are injected into the CREATE TABLE statement.
 */
final class CheckedTable
{
    /**
     * @var array<string, string> constraint name => table, for checks MySQL cannot hold
     */
    public static array $skipped = [];

    /**
     * @var list<int> MySQL 3818 and 3823, MariaDB 1901: the engine cannot hold this CHECK
     */
    private const array UNSUPPORTED_CHECK_ERRORS = [3818, 3823, 1901];

    /**
     * @param  Closure(Blueprint): void  $definition
     * @param  array<string, string>  $checks  constraint name => SQL expression
     */
    public static function create(string $table, Closure $definition, array $checks = []): void
    {
        if (DB::getDriverName() === 'sqlite') {
            self::createOnSqlite($table, $definition, $checks);

            return;
        }

        Schema::create($table, $definition);

        foreach ($checks as $name => $expression) {
            try {
                DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$expression})");
            } catch (QueryException $exception) {
                // MySQL 3818: a CHECK may not read an auto-increment column. MySQL 3823: a CHECK may not read a column that a
                // foreign key with a CASCADE / SET NULL action uses. MariaDB 10.6 reports the first of them as 1901. SQLite keeps both rules; on MySQL the owning service
                // enforces them. The skipped constraint is recorded so nothing is dropped silently (see MysqlSkippedChecksTest).
                if (! in_array($exception->errorInfo[1] ?? null, self::UNSUPPORTED_CHECK_ERRORS, true)) {
                    throw $exception;
                }

                self::$skipped[$name] = $table;
            }
        }
    }

    /**
     * @param  Closure(Blueprint): void  $definition
     * @param  array<string, string>  $checks
     */
    private static function createOnSqlite(string $table, Closure $definition, array $checks): void
    {
        $blueprint = new Blueprint(Schema::getConnection(), $table);
        $blueprint->create();
        $definition($blueprint);

        $statements = $blueprint->toSql();

        if (! str_starts_with($statements[0], 'create table')) {
            throw new LogicException('Unexpected SQLite create statement.');
        }

        $constraints = '';

        foreach ($checks as $name => $expression) {
            $constraints .= ", constraint {$name} check ({$expression})";
        }

        $statements[0] = substr($statements[0], 0, -1).$constraints.')';

        foreach ($statements as $statement) {
            DB::statement(self::withoutMysqlCollation($statement));
        }
    }

    /**
     * SQLite has no utf8mb4_0900_bin collation; its default BINARY comparison already matches (MIG-07).
     */
    private static function withoutMysqlCollation(string $statement): string
    {
        return (string) preg_replace("/ collate '[a-z0-9_]+'/", '', $statement);
    }
}
