<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every boolean column holds only 0 or 1 (database contract): `option_groups.shares_step_with_previous`, added without its CHECK
 * rule by M417, gets it here.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    private const string RULE = 'shares_step_with_previous IN (0, 1)';

    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('option_groups', ['ck_option_groups_shares_step' => self::RULE]);

            return;
        }

        DB::statement('ALTER TABLE option_groups ADD CONSTRAINT ck_option_groups_shares_step CHECK ('.self::RULE.')');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('option_groups', ['ck_option_groups_shares_step']);

            return;
        }

        DB::statement('ALTER TABLE option_groups DROP CONSTRAINT ck_option_groups_shares_step');
    }
};
