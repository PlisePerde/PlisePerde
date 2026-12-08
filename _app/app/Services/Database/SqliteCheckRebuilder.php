<?php

declare(strict_types=1);

namespace App\Services\Database;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Adds or removes named CHECK constraints (and adds foreign keys) on an existing SQLite table (MIG-08, MIG-09, MIG-18).
 * SQLite cannot alter a CHECK, and Laravel's `foreign()` on SQLite rebuilds the table from columns, indexes and foreign keys only, so
 * it silently drops every CHECK the table had. This class rebuilds the table the documented way (create copy, copy rows, drop, rename,
 * recreate indexes), keeps every row and the autoincrement counter, and refuses to start while a row would break a new CHECK.
 * Callers must run outside a transaction (`public $withinTransaction = false;`) because foreign key enforcement is switched off.
 */
final class SqliteCheckRebuilder
{
    private const string COPY_SUFFIX = '__rebuild';

    /**
     * Adds the checks the table does not hold yet (matched by name); a check that is already there is left alone.
     *
     * @param  array<string, string>  $checks  constraint name => SQL expression
     */
    public static function add(string $table, array $checks): void
    {
        $sql = self::tableSql($table);

        if (DB::pretending()) {
            return;
        }

        $missing = array_filter($checks, static fn (string $expression, string $name): bool => ! self::holds($sql, $name), ARRAY_FILTER_USE_BOTH);

        if ($missing === []) {
            return;
        }

        foreach ($missing as $name => $expression) {
            $broken = (int) DB::selectOne("SELECT COUNT(*) AS broken FROM \"{$table}\" WHERE NOT ({$expression})")?->broken;

            if ($broken > 0) {
                throw new RuntimeException("{$broken} row(s) of {$table} break {$name}; repair them before this migration.");
            }
        }

        $constraints = '';

        foreach ($missing as $name => $expression) {
            $constraints .= ", constraint {$name} check ({$expression})";
        }

        self::rebuild($table, $sql, static fn (string $definition): string => substr(rtrim($definition), 0, -1).$constraints.')');
    }

    /**
     * Removes the named checks from the table when it holds them.
     *
     * @param  list<string>  $names
     */
    public static function drop(string $table, array $names): void
    {
        $sql = self::tableSql($table);

        if (DB::pretending()) {
            return;
        }

        $present = array_values(array_filter($names, static fn (string $name): bool => self::holds($sql, $name)));

        if ($present === []) {
            return;
        }

        self::rebuild($table, $sql, static function (string $definition) use ($present): string {
            foreach ($present as $name) {
                $definition = self::withoutConstraint($definition, $name);
            }

            return $definition;
        });
    }

    /**
     * The named CHECK constraints a table holds now, e.g. to put them back after a change that rebuilds the table without them.
     *
     * @return array<string, string> constraint name => SQL expression
     */
    public static function checks(string $table): array
    {
        $sql = self::tableSql($table);
        preg_match_all('/,\s*constraint\s+"?(\w+)"?\s+check\s*\(/i', $sql, $found, PREG_OFFSET_CAPTURE);
        $checks = [];

        foreach ($found[1] as $index => [$name]) {
            $from = $found[0][$index][1] + strlen($found[0][$index][0]);
            $checks[$name] = substr($sql, $from, self::closingBracket($sql, $from) - $from);
        }

        return $checks;
    }

    /**
     * Makes nullable columns NOT NULL without losing the table's CHECK constraints, which `->change()` on SQLite would drop. Refuses
     * while a row still holds no value. A column that is already NOT NULL is left alone.
     *
     * @param  list<string>  $columns
     */
    public static function requireColumns(string $table, array $columns): void
    {
        $sql = self::tableSql($table);

        if (DB::pretending()) {
            return;
        }

        $optional = collect(DB::select('SELECT name FROM pragma_table_info(?) WHERE "notnull" = 0', [$table]))->map(static fn (mixed $row): string => (string) ((array) $row)['name'])->all();
        $nullable = array_values(array_intersect($columns, $optional));

        if ($nullable === []) {
            return;
        }

        foreach ($nullable as $column) {
            if (DB::table($table)->whereNull($column)->exists()) {
                throw new RuntimeException("{$table}.{$column} still has empty rows; fill them before this migration.");
            }
        }

        self::rebuild($table, $sql, static function (string $definition) use ($table, $nullable): string {
            foreach ($nullable as $column) {
                $definition = (string) preg_replace('/([(,]\s*"'.preg_quote($column, '/').'"\s+[a-z]+(?:\([0-9, ]+\))?(?:\s+collate\s+"?[a-z0-9_]+"?)?)/i', '${1} not null', $definition, 1, $count);

                if ($count !== 1) {
                    throw new RuntimeException("Unexpected definition of {$table}.{$column}.");
                }
            }

            return $definition;
        });
    }

    /**
     * Makes NOT NULL columns optional without losing the table's CHECK constraints. A column that is already optional is left alone.
     *
     * @param  list<string>  $columns
     */
    public static function relaxColumns(string $table, array $columns): void
    {
        $sql = self::tableSql($table);

        if (DB::pretending()) {
            return;
        }

        $required = collect(DB::select('SELECT name FROM pragma_table_info(?) WHERE "notnull" = 1', [$table]))->map(static fn (mixed $row): string => (string) ((array) $row)['name'])->all();
        $strict = array_values(array_intersect($columns, $required));

        if ($strict === []) {
            return;
        }

        self::rebuild($table, $sql, static function (string $definition) use ($table, $strict): string {
            foreach ($strict as $column) {
                $definition = (string) preg_replace('/([(,]\s*"'.preg_quote($column, '/').'"\s+[^,()]*(?:\([0-9, ]+\))?[^,()]*?)\s+not null/i', '${1}', $definition, 1, $count);

                if ($count !== 1) {
                    throw new RuntimeException("Unexpected definition of {$table}.{$column}.");
                }
            }

            return $definition;
        });
    }

    /**
     * Changes the delete action of one foreign key (by its column) on an existing table, e.g. `cascade` to `restrict`; rows are kept.
     * Does nothing when the foreign key already has the wanted action.
     */
    public static function setForeignKeyDeleteAction(string $table, string $column, string $from, string $to): void
    {
        $sql = self::tableSql($table);
        $pattern = '/(foreign key\s*\(\s*"?'.preg_quote($column, '/').'"?\s*\)[^,()]*?(?:\([^)]*\))?\s*on delete\s+)'.preg_quote($from, '/').'/i';

        if (DB::pretending() || ! preg_match($pattern, $sql)) {
            return;
        }

        self::rebuild($table, $sql, static fn (string $definition): string => (string) preg_replace($pattern, '${1}'.$to, $definition, 1));
    }

    /**
     * Adds a foreign key to an existing table, keeping rows, indexes and CHECKs (`Schema::table()->foreign()` on SQLite would drop the
     * CHECKs, MIG-21). Does nothing when the column already points at that table. The rebuild fails when a row has no target.
     */
    public static function addForeignKey(string $table, string $column, string $references, string $referencedColumn = 'id', string $onDelete = 'restrict'): void
    {
        $sql = self::tableSql($table);

        if (DB::pretending() || DB::selectOne('SELECT 1 AS found FROM pragma_foreign_key_list(?) WHERE "from" = ? AND "table" = ?', [$table, $column, $references]) !== null) {
            return;
        }

        $clause = self::foreignKeyClause($column, $references, $referencedColumn, $onDelete);

        self::rebuild($table, $sql, static fn (string $definition): string => substr(rtrim($definition), 0, -1).$clause.')');
    }

    /**
     * Removes the single-column foreign key from `$column` to `$references`, keeping rows, indexes and CHECKs. The clause is found
     * however it is written: a later table rebuild drops a constraint name and adds an `on update` action. Does nothing when it
     * is not there.
     */
    public static function dropForeignKey(string $table, string $column, string $references): void
    {
        $sql = self::tableSql($table);
        $pattern = '/,\s*(?:constraint\s+"?[a-z0-9_]+"?\s+)?foreign key\s*\(\s*"?'.preg_quote($column, '/').'"?\s*\)\s*references\s+"?'.preg_quote($references, '/').'"?\s*\([^)]*\)(?:\s+on (?:delete|update) (?:set null|set default|cascade|restrict|no action))*/i';

        if (DB::pretending() || preg_match($pattern, $sql) !== 1) {
            return;
        }

        self::rebuild($table, $sql, static fn (string $definition): string => (string) preg_replace($pattern, '', $definition));
    }

    private static function foreignKeyClause(string $column, string $references, string $referencedColumn, string $onDelete): string
    {
        return ", foreign key(\"{$column}\") references \"{$references}\"(\"{$referencedColumn}\") on delete {$onDelete}";
    }

    /**
     * Swaps one foreign key clause of a table for another (both written as SQLite stores them); rows, indexes and CHECKs are kept.
     * Does nothing when the new clause is already there.
     */
    public static function replaceForeignKey(string $table, string $from, string $to): void
    {
        $sql = self::tableSql($table);

        if (DB::pretending() || stripos($sql, $to) !== false) {
            return;
        }

        if (stripos($sql, $from) === false) {
            throw new RuntimeException("{$table} does not hold the foreign key to replace: {$from}");
        }

        self::rebuild($table, $sql, static fn (string $definition): string => str_ireplace($from, $to, $definition));
    }

    /**
     * Adds one foreign key clause (as SQLite writes it) to an existing table, keeping its rows, indexes and CHECKs, which Laravel's
     * own `foreign()` on SQLite would drop. Does nothing when the table already holds a constraint of that name.
     */
    public static function addNamedForeignKey(string $table, string $name, string $clause): void
    {
        $sql = self::tableSql($table);

        if (DB::pretending() || stripos($sql, $name) !== false) {
            return;
        }

        self::rebuild($table, $sql, static fn (string $definition): string => substr(rtrim($definition), 0, -1).', constraint "'.$name.'" '.$clause.')');
    }

    private static function tableSql(string $table): string
    {
        if (DB::pretending()) {
            return '';
        }

        $sql = DB::table('sqlite_master')->where('type', 'table')->where('name', $table)->value('sql');

        if (! is_string($sql)) {
            throw new RuntimeException("Table {$table} does not exist.");
        }

        return $sql;
    }

    private static function holds(string $sql, string $name): bool
    {
        return (bool) preg_match('/constraint\s+"?'.preg_quote($name, '/').'"?\s+check\s*\(/i', $sql);
    }

    /**
     * Cuts `, constraint name check (...)` out of a CREATE TABLE statement, matching the closing bracket of the expression.
     */
    private static function withoutConstraint(string $definition, string $name): string
    {
        if (! preg_match('/,\s*constraint\s+"?'.preg_quote($name, '/').'"?\s+check\s*\(/i', $definition, $match, PREG_OFFSET_CAPTURE)) {
            return $definition;
        }

        $start = $match[0][1];
        $end = self::closingBracket($definition, $start + strlen($match[0][0]));

        return substr($definition, 0, $start).substr($definition, $end + 1);
    }

    /**
     * The position of the bracket that closes an expression opened just before `$from`, quotes skipped.
     */
    private static function closingBracket(string $definition, int $from): int
    {
        $depth = 1;
        $quote = null;

        for ($position = $from, $length = strlen($definition); $position < $length; $position++) {
            $character = $definition[$position];

            if ($quote !== null) {
                $quote = $character === $quote ? null : $quote;

                continue;
            }

            if ($character === "'" || $character === '"') {
                $quote = $character;
            } elseif ($character === '(') {
                $depth++;
            } elseif ($character === ')' && --$depth === 0) {
                return $position;
            }
        }

        throw new RuntimeException('Could not find the end of a CHECK expression.');
    }

    /**
     * @param  callable(string): string  $transform  turns the CREATE TABLE statement into the new one
     */
    private static function rebuild(string $table, string $sql, callable $transform): void
    {
        $copy = $table.self::COPY_SUFFIX;
        $definition = (string) preg_replace('/^create table\s+"?'.preg_quote($table, '/').'"?/i', "create table \"{$copy}\"", $transform($sql), 1, $count);

        if ($count !== 1) {
            throw new RuntimeException("Unexpected CREATE TABLE statement for {$table}.");
        }

        $dependents = DB::table('sqlite_master')
            ->where('tbl_name', $table)
            ->whereIn('type', ['index', 'trigger'])
            ->whereNotNull('sql')
            ->pluck('sql')
            ->all();
        $sequence = DB::table('sqlite_sequence')->where('name', $table)->value('seq');

        // A generated column is computed by the database and refuses to be written, so only the stored ones are copied.
        $stored = collect(DB::select('SELECT name FROM pragma_table_xinfo(?) WHERE hidden = 0 ORDER BY cid', [$table]))
            ->map(static fn (mixed $column): string => '"'.((array) $column)['name'].'"')
            ->implode(', ');

        Schema::disableForeignKeyConstraints();

        try {
            DB::transaction(static function () use ($table, $copy, $definition, $dependents, $sequence, $stored): void {
                DB::statement($definition);
                DB::statement("INSERT INTO \"{$copy}\" ({$stored}) SELECT {$stored} FROM \"{$table}\"");
                DB::statement("DROP TABLE \"{$table}\"");
                DB::statement("ALTER TABLE \"{$copy}\" RENAME TO \"{$table}\"");

                foreach ($dependents as $statement) {
                    DB::statement($statement);
                }

                if ($sequence !== null) {
                    DB::table('sqlite_sequence')->updateOrInsert(['name' => $table], ['seq' => $sequence]);
                }

                $violations = DB::select('PRAGMA foreign_key_check');

                if ($violations !== []) {
                    throw new RuntimeException("Rebuilding {$table} left rows with a broken foreign key.");
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }
}
