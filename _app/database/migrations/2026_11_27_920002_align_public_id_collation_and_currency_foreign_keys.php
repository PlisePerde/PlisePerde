<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Brings older tables in line with the database contract (ADR 0080):
 * - every public_id CHAR(26) is utf8mb4_0900_bin (DBC-21), so ULID lookups are case-sensitive everywhere (MySQL only;
 *   SQLite compares binary already). Values are ASCII ULIDs, so no row and no unique index changes meaning.
 * - quotes, offer_daily_stats and goods_receipt_items point their currency_code at currencies.code like the other money tables.
 * An existing orphan currency code makes the foreign key fail and the migration stop; nothing is rewritten.
 */
return new class extends Migration
{
    private const array CURRENCY_COLUMNS = [
        'quotes' => 'fk_quotes_currency',
        'offer_daily_stats' => 'fk_offer_daily_stats_currency',
        'goods_receipt_items' => 'fk_goods_receipt_items_currency',
    ];

    public function up(): void
    {
        $this->alignPublicIdCollation();

        foreach ($this->currencyColumns() as $table => $constraint) {
            $this->alignCurrencyColumn($table);

            Schema::table($table, function (Blueprint $blueprint) use ($constraint): void {
                $blueprint->foreign('currency_code', $constraint)->references('code')->on('currencies')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->currencyColumns() as $table => $constraint) {
            // The key can be absent: `quotes` (ADR-0713) comes back from its own migration without it.
            if (DB::getDriverName() !== 'sqlite' && ! in_array($constraint, array_column(Schema::getForeignKeys($table), 'name'), true)) {
                continue;
            }

            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropForeign(DB::getDriverName() === 'sqlite' ? ['currency_code'] : $constraint));
        }
    }

    /**
     * The tables that still exist: the quote module (ADR-0713) dropped `quotes` after this migration ran.
     *
     * @return array<string, string>
     */
    private function currencyColumns(): array
    {
        return array_filter(self::CURRENCY_COLUMNS, static fn (string $constraint, string $table): bool => Schema::hasTable($table), ARRAY_FILTER_USE_BOTH);
    }

    private function alignPublicIdCollation(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        $columns = DB::select(
            "SELECT c.TABLE_NAME AS table_name, c.IS_NULLABLE AS is_nullable FROM information_schema.COLUMNS c JOIN information_schema.TABLES t ON t.TABLE_SCHEMA = c.TABLE_SCHEMA AND t.TABLE_NAME = c.TABLE_NAME AND t.TABLE_TYPE = 'BASE TABLE' WHERE c.TABLE_SCHEMA = DATABASE() AND c.COLUMN_NAME = 'public_id' AND c.DATA_TYPE = 'char' AND c.COLLATION_NAME <> 'utf8mb4_0900_bin'"
        );

        foreach ($columns as $column) {
            $null = $column->is_nullable === 'YES' ? 'NULL' : 'NOT NULL';
            DB::statement("ALTER TABLE `{$column->table_name}` MODIFY `public_id` CHAR(26) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin {$null}");
        }
    }

    private function alignCurrencyColumn(string $table): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        $nullable = collect(Schema::getColumns($table))->firstWhere('name', 'currency_code')['nullable'] ?? false;
        $default = $nullable ? '' : " DEFAULT 'TRY'";
        $null = $nullable ? 'NULL' : 'NOT NULL';

        DB::statement("ALTER TABLE `{$table}` MODIFY `currency_code` CHAR(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin {$null}{$default}");
    }
};
