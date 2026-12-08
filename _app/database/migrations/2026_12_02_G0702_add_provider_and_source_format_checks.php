<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * `invoices.provider` and `consents.source` are open sets on purpose: a new e-invoice driver or consent channel must not need a
 * migration (ADR-0367). The database still refuses an empty or upper-case key, the shape every writer already uses. A row that
 * breaks the rule stops the migration; nothing is rewritten.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    /**
     * @return array<string, array<string, string>> table => constraint name => expression
     */
    private function checks(): array
    {
        return [
            'invoices' => ['ck_invoices_provider_key' => "length(provider) >= 2 AND provider NOT GLOB '*[^a-z0-9_]*'"],
            'consents' => ['ck_consents_source_key' => "length(source) >= 2 AND source NOT GLOB '*[^a-z0-9_]*'"],
        ];
    }

    public function up(): void
    {
        foreach ($this->checks() as $table => $checks) {
            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::add($table, $checks);

                continue;
            }

            foreach ($checks as $name => $expression) {
                DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK (".$this->mysql($expression).')');
            }
        }
    }

    public function down(): void
    {
        foreach ($this->checks() as $table => $checks) {
            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::drop($table, array_keys($checks));

                continue;
            }

            foreach (array_keys($checks) as $name) {
                DB::statement("ALTER TABLE {$table} DROP CHECK {$name}");
            }
        }
    }

    /** MySQL has no GLOB; the same rule is a case-sensitive regular expression there (`REGEXP BINARY` is refused by MySQL 8 on text columns). */
    private function mysql(string $expression): string
    {
        return (string) preg_replace_callback("/(\w+) NOT GLOB '[^']*'/", static fn (array $m): string => "regexp_like({$m[1]}, '^[a-z0-9_]+$', 'c')", $expression);
    }
};
