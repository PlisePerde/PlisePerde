<?php

declare(strict_types=1);

use App\Services\Database\ColumnDefault;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The `*_key` columns that migration 2026_11_28_180001 did not list or that were created after it compare byte by byte on MySQL
 * too (MIG-07, DBC-21). Same rules as that migration: SQLite already compares binary, values do not change, and a binary comparison
 * is stricter than the default one, so no unique index can start to collide. A column already binary is skipped.
 */
return new class extends Migration
{
    private const string COLLATION = 'utf8mb4_0900_bin';

    private const array COLUMNS = [
        'backup_runs' => ['destination_key'],
        'content_freshness' => ['target_key'],
        'generated_documents' => ['variant_key', 'storage_key'],
        'message_logs' => ['dedup_key'],
        'options' => ['colour_family_key'],
        'order_items' => ['light_transmission_key'],
        'reconciliation_findings' => ['check_key', 'resolution_operation_key'],
        'reconciliation_runs' => ['check_key'],
        'shipping_quotes' => ['promotion_key'],
        'text_overrides' => ['text_key'],
        'warranty_registrations' => ['component_key'],
    ];

    public function up(): void
    {
        $this->align(self::COLLATION);
    }

    /**
     * Back to the connection's default collation. No value changes; where a looser comparison would merge two stored keys, MySQL
     * refuses the unique index and the rollback stops instead of losing a row (MIG-18).
     */
    public function down(): void
    {
        $this->align((string) config('database.connections.'.DB::connection()->getName().'.collation'));
    }

    private function align(string $collation): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        // A string foreign key refuses a collation change while checks are on; both sides of every listed pair change together.
        DB::statement('SET SESSION foreign_key_checks = 0');

        try {
            foreach (self::COLUMNS as $table => $columns) {
                $changes = array_filter(array_map(fn (string $column): ?string => $this->modification($table, $column, $collation), $columns));

                if ($changes !== []) {
                    DB::statement("ALTER TABLE `{$table}` ".implode(', ', $changes));
                }
            }
        } finally {
            DB::statement('SET SESSION foreign_key_checks = 1');
        }
    }

    /**
     * The MODIFY clause that keeps the column's type, null rule, default and generation expression and changes only the collation.
     */
    private function modification(string $table, string $column, string $collation): ?string
    {
        $row = DB::selectOne(
            'SELECT COLUMN_TYPE AS type, IS_NULLABLE AS nullable, COLUMN_DEFAULT AS fallback, COLLATION_NAME AS collation_name, EXTRA AS extra, GENERATION_EXPRESSION AS expression FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column],
        );

        if ($row === null) {
            throw new RuntimeException("{$table}.{$column} does not exist.");
        }

        if ($row->collation_name === $collation) {
            return null;
        }

        $definition = "MODIFY `{$column}` {$row->type} CHARACTER SET utf8mb4 COLLATE {$collation}";

        if (str_contains((string) $row->extra, 'GENERATED')) {
            $kind = str_contains((string) $row->extra, 'STORED') ? 'STORED' : 'VIRTUAL';

            return "{$definition} GENERATED ALWAYS AS (".stripslashes((string) $row->expression).") {$kind}";
        }

        $definition .= $row->nullable === 'YES' ? ' NULL' : ' NOT NULL';

        $definition .= ColumnDefault::clause($row->fallback === null ? null : (string) $row->fallback);

        return $definition;
    }
};
