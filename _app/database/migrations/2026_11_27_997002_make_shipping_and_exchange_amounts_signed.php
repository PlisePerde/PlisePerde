<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Money is a signed 64-bit integer everywhere (DBC-05, MIG-06); three columns were created `unsigned`. They become BIGINT and keep
 * the "never negative" rule as a named CHECK instead (SQLite stores both the same, so there only the CHECK is added).
 * `$withinTransaction = false` because the SQLite rebuild switches foreign key enforcement off.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    /**
     * @var array<string, array{column: string, check: string, default: string}> table => column, check name, MySQL default clause
     */
    private const array COLUMNS = [
        'returns' => ['column' => 'exchange_excess_minor', 'check' => 'ck_returns_exchange_excess', 'default' => ' DEFAULT 0'],
        'shipping_quotes' => ['column' => 'amount_minor', 'check' => 'ck_shipping_quotes_amount', 'default' => ''],
        'shipping_rates' => ['column' => 'amount_minor', 'check' => 'ck_shipping_rates_amount', 'default' => ''],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $spec) {
            $expression = "{$spec['column']} >= 0";

            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::add($table, [$spec['check'] => $expression]);

                continue;
            }

            DB::statement("ALTER TABLE `{$table}` MODIFY `{$spec['column']}` BIGINT NOT NULL{$spec['default']}");
            DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT {$spec['check']} CHECK ({$expression})");
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as $table => $spec) {
            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::drop($table, [$spec['check']]);

                continue;
            }

            DB::statement("ALTER TABLE `{$table}` DROP CHECK {$spec['check']}");
            DB::statement("ALTER TABLE `{$table}` MODIFY `{$spec['column']}` BIGINT UNSIGNED NOT NULL{$spec['default']}");
        }
    }
};
