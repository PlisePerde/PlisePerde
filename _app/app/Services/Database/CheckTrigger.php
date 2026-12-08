<?php

declare(strict_types=1);

namespace App\Services\Database;

use Illuminate\Support\Facades\DB;

/**
 * The MySQL stand-in for a CHECK the engine refuses to hold (MIG-20): error 3818, the rule reads the auto-increment
 * column, or 3823, it reads a column a CASCADE / SET NULL foreign key writes. A BEFORE INSERT and a BEFORE UPDATE
 * trigger raise the engine's own "check constraint violated" error (3819), so callers see the same failure as for a
 * real CHECK. SQLite holds the CHECK itself and gets no trigger.
 */
final class CheckTrigger
{
    /**
     * @var array<string, string> trigger name suffix => row event
     */
    private const array EVENTS = ['bi' => 'INSERT', 'bu' => 'UPDATE'];

    private const int CHECK_VIOLATED_ERROR = 3819;

    /**
     * @param  string  $expression  the CHECK expression with every column written as `NEW.column`
     */
    public static function create(string $table, string $name, string $expression): void
    {
        if (! self::applies()) {
            return;
        }

        self::drop($name);

        foreach (self::EVENTS as $suffix => $event) {
            self::execute(
                "CREATE TRIGGER {$name}_{$suffix} BEFORE {$event} ON {$table} FOR EACH ROW BEGIN "
                ."IF NOT ({$expression}) THEN SIGNAL SQLSTATE 'HY000' SET MYSQL_ERRNO = ".self::CHECK_VIOLATED_ERROR
                .", MESSAGE_TEXT = 'Check constraint ''{$name}'' is violated.'; END IF; END"
            );
        }
    }

    public static function drop(string $name): void
    {
        if (! self::applies()) {
            return;
        }

        foreach (self::names($name) as $trigger) {
            self::execute("DROP TRIGGER IF EXISTS {$trigger}");
        }
    }

    /**
     * @return list<string> the triggers that stand in for the named CHECK
     */
    public static function names(string $name): array
    {
        return array_map(static fn (string $suffix): string => $name.'_'.$suffix, array_keys(self::EVENTS));
    }

    /**
     * Trigger DDL cannot be prepared by the server, so it is sent as it is. Names and rules come from migrations, never from input.
     */
    private static function execute(string $statement): void
    {
        DB::connection()->getPdo()->exec($statement);
    }

    private static function applies(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }
}
