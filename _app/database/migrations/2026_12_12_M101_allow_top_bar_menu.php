<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The thin strip above the header carries its own menu (spec 066, ADR-0745), so `top_bar` joins the allowed menu locations.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string CHECK = 'ck_menus_location';

    private const string BEFORE = "location_key IN ('header', 'footer_primary', 'footer_secondary', 'mobile_tab')";

    private const string AFTER = "location_key IN ('header', 'top_bar', 'footer_primary', 'footer_secondary', 'mobile_tab')";

    public function up(): void
    {
        $this->replace(self::AFTER);
    }

    /** Refused by the database while a top bar menu is saved; delete it in the panel first. */
    public function down(): void
    {
        $this->replace(self::BEFORE);
    }

    private function replace(string $expression): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('menus', [self::CHECK]);
            SqliteCheckRebuilder::add('menus', [self::CHECK => $expression]);

            return;
        }

        DB::statement('ALTER TABLE menus DROP CHECK '.self::CHECK.', ADD CONSTRAINT '.self::CHECK.' CHECK ('.$expression.')');
    }
};
