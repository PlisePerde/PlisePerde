<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * DBC-36 limit for `installation_teams.coverage_district_ids`: a list of district ids stays far below 4 KiB. Additive.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string CHECK = 'ck_installation_teams_coverage_district_ids_json';

    private const int BYTES = 4096;

    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('installation_teams', [self::CHECK => 'coverage_district_ids IS NULL OR (json_valid(coverage_district_ids) AND length(CAST(coverage_district_ids AS BLOB)) <= '.self::BYTES.')']);

            return;
        }

        DB::statement('ALTER TABLE installation_teams ADD CONSTRAINT '.self::CHECK.' CHECK (coverage_district_ids IS NULL OR JSON_STORAGE_SIZE(coverage_district_ids) <= '.self::BYTES.')');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('installation_teams', [self::CHECK]);

            return;
        }

        DB::statement('ALTER TABLE installation_teams DROP CHECK '.self::CHECK);
    }
};
