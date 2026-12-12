<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Admin records are addressed by an upper-case ULID, never by the internal id (AGENTS.md rule 4, DBC-19, DBC-20).
 * Existing rows keep their data and receive a ULID; the column is added nullable, back-filled in chunks, then made NOT NULL + UNIQUE.
 */
return new class extends Migration
{
    /** The SQLite rebuild below switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    /** SQLite rebuilds a table on `change()` and drops its CHECK constraints, so they are restored (expressions as in the creating migrations). */
    private const array SQLITE_CHECKS = [
        'holidays' => ['ck_holidays_kind' => "kind IN ('public','religious','company')"],
        'installation_teams' => ['ck_installation_teams_capacity' => 'daily_capacity > 0'],
        'menus' => ['ck_menus_location' => "location_key IN ('header', 'footer_primary', 'footer_secondary', 'mobile_tab')"],
        'price_matrices' => ['ck_price_matrices_status' => "status IN ('draft', 'active', 'archived')"],
        'production_capacities' => ['ck_prod_cap_values' => 'weekday BETWEEN 1 AND 7 AND max_units >= 0 AND max_area_mm2 >= 0'],
        'segments' => ['ck_segments_match_mode' => "match_mode in ('all', 'any')"],
    ];

    private const array TABLES = [
        'holidays' => 'uq_holidays_public_id',
        'installation_checklist_items' => 'uq_installation_checklist_items_public_id',
        'installation_teams' => 'uq_installation_teams_public_id',
        'menus' => 'uq_menus_public_id',
        'price_matrices' => 'uq_price_matrices_public_id',
        'production_capacities' => 'uq_production_capacities_public_id',
        'segments' => 'uq_segments_public_id',
    ];

    public function up(): void
    {
        $binary = DB::getDriverName() === 'sqlite' ? 'BINARY' : 'utf8mb4_0900_bin';

        foreach ($this->existingTables() as $table) {
            Schema::table($table, function (Blueprint $blueprint) use ($binary): void {
                $blueprint->char('public_id', 26)->collation($binary)->nullable()->after('id');
            });

            DB::table($table)->whereNull('public_id')->orderBy('id')->chunkById(500, static function ($rows) use ($table): void {
                foreach ($rows as $row) {
                    DB::table($table)->where('id', $row->id)->update(['public_id' => Str::upper((string) Str::ulid())]);
                }
            });

            Schema::table($table, function (Blueprint $blueprint) use ($binary, $table): void {
                $blueprint->char('public_id', 26)->collation($binary)->nullable(false)->change();
                $blueprint->unique('public_id', self::TABLES[$table]);
            });
        }

        $this->restoreSqliteChecks();
    }

    public function down(): void
    {
        foreach ($this->existingTables() as $table) {
            $index = self::TABLES[$table];

            Schema::table($table, function (Blueprint $blueprint) use ($index): void {
                $blueprint->dropUnique($index);
            });

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropColumn('public_id');
            });
        }

        $this->restoreSqliteChecks();
    }

    /**
     * The tables of the list that still exist: a table dropped by a later release (the price tables) has nothing left to change.
     *
     * @return list<string>
     */
    private function existingTables(): array
    {
        return array_values(array_filter(array_keys(self::TABLES), static fn (string $table): bool => Schema::hasTable($table)));
    }

    private function restoreSqliteChecks(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        foreach (self::SQLITE_CHECKS as $table => $checks) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            SqliteCheckRebuilder::add($table, $checks);
        }
    }
};
