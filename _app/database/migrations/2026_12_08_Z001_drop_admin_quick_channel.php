<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The staff quick order screen is gone (ADR-0712), so its promotion channel goes with it: the channel check lists the two remaining
 * channels. The rows and permissions go in the data step `2026_12_08_Z000_delete_admin_quick_data.php`, which runs first.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string CHECK = 'ck_promotion_eligibilities_channel';

    private const string RULE = "channel_key IS NULL OR channel_key IN ('storefront', 'b2b')";

    private const string OLD_RULE = "channel_key IS NULL OR channel_key IN ('storefront', 'admin_quick', 'b2b')";

    public function up(): void
    {
        $this->replaceCheck(self::RULE);
    }

    public function down(): void
    {
        $this->replaceCheck(self::OLD_RULE);
    }

    private function replaceCheck(string $rule): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('promotion_eligibilities', [self::CHECK]);
            SqliteCheckRebuilder::add('promotion_eligibilities', [self::CHECK => $rule]);

            return;
        }

        DB::statement('ALTER TABLE promotion_eligibilities DROP CHECK '.self::CHECK);
        DB::statement('ALTER TABLE promotion_eligibilities ADD CONSTRAINT '.self::CHECK.' CHECK ('.$rule.')');
    }
};
