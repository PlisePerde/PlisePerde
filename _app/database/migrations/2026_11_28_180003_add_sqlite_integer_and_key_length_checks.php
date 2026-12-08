<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SQLite does not enforce a column type or a VARCHAR length, MySQL does. On SQLite only: every money and quantity column refuses a
 * fractional or text value (`typeof`), and the critical keys keep their MySQL length (contract.md §6, conventions.md §2 and §3).
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string NUMERIC_COLUMNS = '/(_minor|_qty|_mm|_mm2)$|^quantity$|^delta_/';

    /** table.column => the MySQL length. */
    private const array KEY_LENGTHS = [
        'product_variants.sku_key' => 64,
        'materials.code_key' => 64,
        'promotion_codes.code_key' => 64,
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        foreach ($this->tables() as $table) {
            $checks = $this->checks($table);

            if ($checks !== []) {
                SqliteCheckRebuilder::add($table, $checks);
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        foreach ($this->tables() as $table) {
            $names = array_keys($this->checks($table));

            if ($names !== []) {
                SqliteCheckRebuilder::drop($table, $names);
            }
        }
    }

    /**
     * @return list<string>
     */
    private function tables(): array
    {
        return array_values(array_map(strval(...), DB::table('sqlite_master')->where('type', 'table')->where('name', 'not like', 'sqlite_%')->orderBy('name')->pluck('name')->all()));
    }

    /**
     * @return array<string, string>
     */
    private function checks(string $table): array
    {
        $checks = [];

        foreach (DB::select('SELECT name, lower(type) AS type FROM pragma_table_info(?)', [$table]) as $column) {
            $name = (string) $column->name;

            if (str_contains((string) $column->type, 'int') && preg_match(self::NUMERIC_COLUMNS, $name) === 1) {
                $checks[$this->name($table, $name, 'int')] = "{$name} IS NULL OR typeof({$name}) = 'integer'";
            }

            $length = self::KEY_LENGTHS["{$table}.{$name}"] ?? ($name === 'public_id' ? 26 : null);

            if ($length !== null) {
                $checks[$this->name($table, $name, 'len')] = "{$name} IS NULL OR length({$name}) <= {$length}";
            }
        }

        return $checks;
    }

    private function name(string $table, string $column, string $suffix): string
    {
        $name = "ck_{$table}_{$column}_{$suffix}";

        return strlen($name) <= 64 ? $name : 'ck_'.substr($table, 0, 20).'_'.substr(sha1($table.$column), 0, 8)."_{$suffix}";
    }
};
