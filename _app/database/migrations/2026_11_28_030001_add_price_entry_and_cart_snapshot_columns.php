<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What a price needs to be checked again later (docs/04-database/schema/cart-orders.md, catalog.md):
 * - `cart_items`: the typed unit price with VAT when the catalogue holds VAT-included amounts (spec 062) and the price document the
 *   line was quoted with (FYT-10, FYT-45);
 * - `carts.fx_rate_id`: the exchange rate the cart was last priced with (BLG-19);
 * - `price_history.entered_amount_minor`: the typed amount of a history row, so a struck-through price is exact (spec 062);
 * - `orders.fx_margin_basis_points`: the margin of the order's conversion (FYT-39).
 * Every column is nullable and additive. SQLite adds the foreign key through the rebuilder, which keeps the table's CHECKs.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    private const string CART_RATE_KEY = 'fk_carts_fx_rate';

    private const string SNAPSHOT_CHECK = 'ck_cart_items_quoted_snapshot_json';

    private const int SNAPSHOT_BYTES = 65536;

    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table): void {
            $table->bigInteger('quoted_entered_unit_minor')->nullable();
            $table->json('quoted_snapshot')->nullable();
        });
        Schema::table('price_history', function (Blueprint $table): void {
            $table->bigInteger('entered_amount_minor')->nullable();
        });
        Schema::table('orders', function (Blueprint $table): void {
            $table->integer('fx_margin_basis_points')->nullable();
        });
        Schema::table('carts', function (Blueprint $table): void {
            $table->unsignedBigInteger('fx_rate_id')->nullable();
        });

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('cart_items', [self::SNAPSHOT_CHECK => 'quoted_snapshot IS NULL OR (json_valid(quoted_snapshot) AND length(CAST(quoted_snapshot AS BLOB)) <= '.self::SNAPSHOT_BYTES.')']);
            SqliteCheckRebuilder::addNamedForeignKey('carts', self::CART_RATE_KEY, 'foreign key ("fx_rate_id") references "fx_rates"("id") on delete restrict');

            return;
        }

        DB::statement('ALTER TABLE cart_items ADD CONSTRAINT '.self::SNAPSHOT_CHECK.' CHECK (quoted_snapshot IS NULL OR JSON_STORAGE_SIZE(quoted_snapshot) <= '.self::SNAPSHOT_BYTES.')');
        Schema::table('carts', function (Blueprint $table): void {
            $table->foreign('fx_rate_id', self::CART_RATE_KEY)->references('id')->on('fx_rates')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::dropForeignKey('carts', 'fx_rate_id', 'fx_rates');
            SqliteCheckRebuilder::drop('cart_items', [self::SNAPSHOT_CHECK]);
        } else {
            Schema::table('carts', fn (Blueprint $table) => $table->dropForeign(self::CART_RATE_KEY));
            DB::statement('ALTER TABLE cart_items DROP CHECK '.self::SNAPSHOT_CHECK);
        }

        Schema::table('carts', fn (Blueprint $table) => $table->dropColumn('fx_rate_id'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('fx_margin_basis_points'));
        Schema::table('price_history', fn (Blueprint $table) => $table->dropColumn('entered_amount_minor'));
        Schema::table('cart_items', fn (Blueprint $table) => $table->dropColumn(['quoted_entered_unit_minor', 'quoted_snapshot']));
    }
};
