<?php

declare(strict_types=1);

namespace App\Services\Database;

use Illuminate\Support\Facades\DB;

/**
 * Makes a ledger table append-only in the database itself (DBS-04-0006, DBS-04-0266): a BEFORE UPDATE and a BEFORE DELETE
 * trigger refuse the statement, so a stray query or a database console cannot rewrite history. An update may still be let
 * through when it changes nothing but the listed columns (a link written once, a reference a foreign key clears).
 */
final class ImmutableRowTrigger
{
    private const string SQLSTATE = '45000';

    /**
     * @param  string  $guardedUpdateCondition  SQL over OLD/NEW that is true when the update must be refused; null refuses every update
     * @param  bool  $refuseDelete  whether DELETE is refused as well
     * @param  string  $guardedDeleteCondition  SQL over OLD that is true when the delete must be refused (every delete by default)
     */
    public static function create(string $table, ?string $guardedUpdateCondition = null, bool $refuseDelete = true, string $guardedDeleteCondition = '1 = 1'): void
    {
        self::drop($table);

        $update = $guardedUpdateCondition ?? '1 = 1';
        self::statement($table, 'bu', 'UPDATE', $update);

        if ($refuseDelete) {
            self::statement($table, 'bd', 'DELETE', $guardedDeleteCondition);
        }
    }

    public static function drop(string $table): void
    {
        foreach (['bu', 'bd'] as $suffix) {
            self::execute('DROP TRIGGER IF EXISTS '.self::name($table, $suffix));
        }
    }

    /**
     * @param  list<string>  $columns
     * @return string SQL over OLD/NEW that is true when any listed column differs, NULL-safe on both engines
     */
    public static function anyChanged(array $columns): string
    {
        $differs = static fn (string $column): string => DB::getDriverName() === 'sqlite'
            ? "OLD.{$column} IS NOT NEW.{$column}"
            : "NOT (OLD.{$column} <=> NEW.{$column})";

        return '('.implode(' OR ', array_map($differs, $columns)).')';
    }

    public static function name(string $table, string $suffix): string
    {
        return "{$table}_immutable_{$suffix}";
    }

    private static function statement(string $table, string $suffix, string $event, string $condition): void
    {
        $name = self::name($table, $suffix);
        $message = "Rows of {$table} are append-only.";

        if (DB::getDriverName() === 'sqlite') {
            self::execute("CREATE TRIGGER {$name} BEFORE {$event} ON {$table} FOR EACH ROW WHEN {$condition} BEGIN SELECT RAISE(ABORT, '{$message}'); END");

            return;
        }

        self::execute(
            "CREATE TRIGGER {$name} BEFORE {$event} ON {$table} FOR EACH ROW BEGIN IF {$condition} THEN "
            ."SIGNAL SQLSTATE '".self::SQLSTATE."' SET MESSAGE_TEXT = '{$message}'; END IF; END"
        );
    }

    /**
     * Trigger DDL cannot be prepared by the server, so it is sent as it is. Names come from migrations, never from input.
     */
    private static function execute(string $statement): void
    {
        DB::connection()->getPdo()->exec($statement);
    }
}
