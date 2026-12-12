<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * `quotes.currency_code` and `offer_daily_stats.currency_code` carried a hard-coded `TRY` default (NO-HARDCODE, DBC-21). The base
 * currency comes from settings and both writers pass it explicitly, so the default only hid a missing value. MySQL only: SQLite
 * cannot drop a column default without rebuilding the table, and the writers never rely on it there either.
 */
return new class extends Migration
{
    private const array TABLES = ['quotes', 'offer_daily_stats'];

    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE `{$table}` ALTER COLUMN `currency_code` DROP DEFAULT");
        }
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE `{$table}` ALTER COLUMN `currency_code` SET DEFAULT 'TRY'");
        }
    }
};
