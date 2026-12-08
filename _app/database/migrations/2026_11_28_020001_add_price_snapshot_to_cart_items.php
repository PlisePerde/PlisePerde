<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What a cart line was priced with (SPT-05, SCO-05): the breakdown, the exchange rate record and the pricing policy version, plus the
 * unit price the customer saw before the last repricing, so the cart can mark the line "price updated" (SPT-14, SPT-08).
 * All columns are nullable and additive; existing rows are untouched.
 *
 * On SQLite the foreign key is written with its column, because Laravel's `foreign()` would rebuild the table and drop its CHECKs.
 */
return new class extends Migration
{
    /** The SQLite rebuild that adds the JSON check switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string SQLITE_REFERENCE = ' references "fx_rates"("id") on delete restrict';

    private const string JSON_CHECK = 'ck_cart_items_price_breakdown_snapshot_json';

    private const int JSON_LIMIT = 65536;

    private const string AMOUNTS_CHECK = 'ck_cart_items_minor_amounts';

    /** The amounts check of G0401 without the money column this migration owns. */
    private const string REMAINING_AMOUNTS = '(quoted_unit_price_minor IS NULL OR quoted_unit_price_minor >= 0) AND (quoted_entered_unit_minor IS NULL OR quoted_entered_unit_minor >= 0)';

    /** The agreed unit price column the quote module (ADR-0713) removed later; its clause stays only while the column exists. */
    private const string FIXED_AMOUNT_CLAUSE = ' AND (fixed_unit_net_minor IS NULL OR fixed_unit_net_minor >= 0)';

    public function up(): void
    {
        $sqlite = DB::getDriverName() === 'sqlite';

        Schema::table('cart_items', function (Blueprint $table): void {
            $table->json('price_breakdown_snapshot')->nullable();
            $table->unsignedSmallInteger('pricing_policy_version')->nullable();
            $table->bigInteger('previous_unit_price_minor')->nullable();
        });

        if ($sqlite) {
            DB::statement('ALTER TABLE cart_items ADD COLUMN "fx_rate_id" integer'.self::SQLITE_REFERENCE);
            SqliteCheckRebuilder::add('cart_items', [self::JSON_CHECK => 'price_breakdown_snapshot IS NULL OR (json_valid(price_breakdown_snapshot) AND length(CAST(price_breakdown_snapshot AS BLOB)) <= '.self::JSON_LIMIT.')']);

            return;
        }

        Schema::table('cart_items', function (Blueprint $table): void {
            $table->unsignedBigInteger('fx_rate_id')->nullable();
            $table->foreign('fx_rate_id', 'fk_cart_items_fx_rate')->references('id')->on('fx_rates')->restrictOnDelete();
        });
        DB::statement('ALTER TABLE cart_items ADD CONSTRAINT '.self::JSON_CHECK.' CHECK (price_breakdown_snapshot IS NULL OR JSON_STORAGE_SIZE(price_breakdown_snapshot) <= '.self::JSON_LIMIT.')');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            // The later integer check of the money column (180003) goes first: SQLite refuses to drop a column a CHECK names.
            // Any later check that names the money column (the integer check, the non-negative amounts check) goes too, for the same reason.
            $naming = array_keys(array_filter(SqliteCheckRebuilder::checks('cart_items'), static fn (string $expression): bool => str_contains($expression, 'previous_unit_price_minor')));
            SqliteCheckRebuilder::drop('cart_items', array_values(array_unique([self::JSON_CHECK, 'ck_cart_items_previous_unit_price_minor_int', ...$naming])));
            SqliteCheckRebuilder::replaceForeignKey('cart_items', '"fx_rate_id" integer'.self::SQLITE_REFERENCE, '"fx_rate_id" integer');
            $this->dropColumns();

            return;
        }

        // MySQL refuses (3959) to drop a column a CHECK names: the later amounts check (G0401) goes first and comes back for the columns that stay.
        DB::statement('ALTER TABLE cart_items DROP CHECK '.self::JSON_CHECK);
        $naming = $this->checksNamingTheMoneyColumn();

        foreach ($naming as $name) {
            DB::statement('ALTER TABLE cart_items DROP CHECK '.$name);
        }

        Schema::table('cart_items', static fn (Blueprint $table) => $table->dropForeign('fk_cart_items_fx_rate'));
        $this->dropColumns();

        if (in_array(self::AMOUNTS_CHECK, $naming, true)) {
            DB::statement('ALTER TABLE cart_items ADD CONSTRAINT '.self::AMOUNTS_CHECK.' CHECK ('.self::REMAINING_AMOUNTS.(Schema::hasColumn('cart_items', 'fixed_unit_net_minor') ? self::FIXED_AMOUNT_CLAUSE : '').')');
        }
    }

    private function dropColumns(): void
    {
        Schema::table('cart_items', static fn (Blueprint $table) => $table->dropColumn(['price_breakdown_snapshot', 'fx_rate_id', 'pricing_policy_version', 'previous_unit_price_minor']));
    }

    /**
     * @return list<string>
     */
    private function checksNamingTheMoneyColumn(): array
    {
        $names = DB::table('information_schema.CHECK_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::connection()->getDatabaseName())
            ->where('CONSTRAINT_NAME', 'like', 'ck\\_cart\\_items\\_%')
            ->where('CHECK_CLAUSE', 'like', '%previous\\_unit\\_price\\_minor%')
            ->pluck('CONSTRAINT_NAME')
            ->all();

        return array_values(array_map(strval(...), $names));
    }
};
