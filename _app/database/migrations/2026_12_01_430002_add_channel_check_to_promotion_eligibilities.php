<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A channel eligibility row names one of the known sales channels (DBS-04-0117). The form already offers only these values; the
 * database now refuses any other one too. A new channel needs a new migration that widens this list. A row that breaks the rule stops
 * the migration; nothing is rewritten.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string CHECK = 'ck_promotion_eligibilities_channel';

    private const string RULE = "channel_key IS NULL OR channel_key IN ('storefront', 'admin_quick', 'b2b')";

    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('promotion_eligibilities', [self::CHECK => self::RULE]);

            return;
        }

        DB::statement('ALTER TABLE promotion_eligibilities ADD CONSTRAINT '.self::CHECK.' CHECK ('.self::RULE.')');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('promotion_eligibilities', [self::CHECK]);

            return;
        }

        DB::statement('ALTER TABLE promotion_eligibilities DROP CHECK '.self::CHECK);
    }
};
