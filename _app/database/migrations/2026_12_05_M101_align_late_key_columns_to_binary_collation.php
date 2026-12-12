<?php

declare(strict_types=1);

use App\Services\Database\ColumnDefault;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Key columns the collation sweep (180001) did not reach compare byte by byte on MySQL too (DBC-21, DBC-22): the scheduler task key,
 * a shipment event's reported status, the merchant failure list's feed key and content hash, and a material's unit, whose closed-set
 * CHECK must refuse `MM` where the default case-insensitive collation would read it as `mm`. SQLite already compares binary, so
 * nothing happens there. Values do not change; a binary comparison is stricter, so no unique key can start to collide.
 */
return new class extends Migration
{
    private const string COLLATION = 'utf8mb4_0900_bin';

    private const array COLUMNS = [
        'scheduler_heartbeats' => ['task_key'],
        'shipment_events' => ['status_key'],
        'merchant_offer_failures' => ['feed_key', 'content_hash'],
        'materials' => ['unit'],
    ];

    public function up(): void
    {
        $this->align(self::COLLATION);
    }

    public function down(): void
    {
        $this->align((string) config('database.connections.'.DB::connection()->getName().'.collation'));
    }

    private function align(string $collation): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (self::COLUMNS as $table => $columns) {
            $changes = array_filter(array_map(fn (string $column): ?string => $this->modification($table, $column, $collation), $columns));

            if ($changes !== []) {
                DB::statement("ALTER TABLE `{$table}` ".implode(', ', $changes));
            }
        }
    }

    /**
     * The MODIFY clause that keeps the column's type, null rule and default and changes only the collation.
     */
    private function modification(string $table, string $column, string $collation): ?string
    {
        $row = DB::selectOne(
            'SELECT COLUMN_TYPE AS type, IS_NULLABLE AS nullable, COLUMN_DEFAULT AS fallback, COLLATION_NAME AS collation_name FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column],
        );

        if ($row === null) {
            throw new RuntimeException("{$table}.{$column} does not exist.");
        }

        if ($row->collation_name === $collation) {
            return null;
        }

        $definition = "MODIFY `{$column}` {$row->type} CHARACTER SET utf8mb4 COLLATE {$collation} ".($row->nullable === 'YES' ? 'NULL' : 'NOT NULL');

        $definition .= ColumnDefault::clause($row->fallback === null ? null : (string) $row->fallback);

        return $definition;
    }
};
