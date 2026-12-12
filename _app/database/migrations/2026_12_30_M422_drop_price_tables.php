<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Price tables (width x height grids) are gone: every product is priced per square metre or at a fixed price. This removes the
 * `price_matrices` and `price_matrix_cells` tables, the three columns that pointed at them (`products.default_price_matrix_id`,
 * `product_options.price_matrix_id`, `customer_group_prices.price_matrix_id`), the `matrix` pricing strategy and the `matrix_cell` bulk price target from the CHECK rules, and the
 * panel permissions of the price table screen. It refuses to run while a product is still priced by a table.
 *
 * Contract step: 2026_11_30_300008_add_scheduled_activation_to_price_matrices.php
 */
return new class extends Migration
{
    /** The SQLite rebuilds switch foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string STRATEGY_CHECK = "pricing_strategy IN ('area', 'fixed')";

    private const string TARGET_CHECK = "target_type IN ('variant','option_override','option_value')";

    private const string STRATEGY_TYPE_CHECK = "(type IN ('standard', 'service', 'fabric_sample') AND pricing_strategy = 'fixed') OR (type = 'made_to_measure' AND (pricing_strategy = 'area' OR (pricing_strategy = 'fixed' AND is_fixed_price_exception = 1)))";

    public function up(): void
    {
        if (DB::table('products')->where('pricing_strategy', 'matrix')->exists()) {
            throw new RuntimeException('A product is still priced by a price table; change its pricing method before this migration.');
        }

        DB::table('customer_group_prices')->whereNull('price_minor')->delete();
        DB::table('price_change_items')->where('target_type', 'matrix_cell')->delete();
        $this->removePermissions();

        if (DB::getDriverName() === 'sqlite') {
            $this->dropOnSqlite();
        } else {
            $this->dropOnMysql();
        }

        Schema::dropIfExists('price_matrix_cells');
        Schema::dropIfExists('price_matrices');
    }

    public function down(): void
    {
        throw new RuntimeException('Price tables were removed for good; restore them from a backup.');
    }

    private function dropOnSqlite(): void
    {
        SqliteCheckRebuilder::drop('products', ['ck_products_matrix', 'ck_products_pricing_strategy', 'ck_products_strategy_type']);
        SqliteCheckRebuilder::drop('customer_group_prices', ['ck_group_prices_one_price']);
        SqliteCheckRebuilder::drop('price_change_items', ['ck_price_change_items_target']);
        SqliteCheckRebuilder::dropForeignKey('products', 'default_price_matrix_id', 'price_matrices');
        SqliteCheckRebuilder::dropForeignKey('product_options', 'price_matrix_id', 'price_matrices');
        SqliteCheckRebuilder::dropForeignKey('customer_group_prices', 'price_matrix_id', 'price_matrices');
        SqliteCheckRebuilder::requireColumns('customer_group_prices', ['price_minor']);

        Schema::table('products', static fn (Blueprint $table) => $table->dropColumn('default_price_matrix_id'));
        Schema::table('product_options', static fn (Blueprint $table) => $table->dropColumn('price_matrix_id'));
        Schema::table('customer_group_prices', static fn (Blueprint $table) => $table->dropColumn('price_matrix_id'));

        SqliteCheckRebuilder::add('products', ['ck_products_pricing_strategy' => self::STRATEGY_CHECK, 'ck_products_strategy_type' => self::STRATEGY_TYPE_CHECK]);
        SqliteCheckRebuilder::add('price_change_items', ['ck_price_change_items_target' => self::TARGET_CHECK]);
    }

    private function dropOnMysql(): void
    {
        DB::statement('ALTER TABLE products DROP CONSTRAINT ck_products_matrix');
        DB::statement('ALTER TABLE products DROP CONSTRAINT ck_products_pricing_strategy');
        DB::statement('ALTER TABLE products DROP CONSTRAINT ck_products_strategy_type');
        DB::statement('ALTER TABLE customer_group_prices DROP CONSTRAINT ck_group_prices_one_price');
        DB::statement('ALTER TABLE price_change_items DROP CONSTRAINT ck_price_change_items_target');

        Schema::table('products', static fn (Blueprint $table) => $table->dropForeign('fk_products_default_matrix'));
        Schema::table('product_options', static fn (Blueprint $table) => $table->dropForeign('fk_product_options_matrix'));
        Schema::table('customer_group_prices', static fn (Blueprint $table) => $table->dropForeign('fk_group_prices_matrix'));

        Schema::table('products', static fn (Blueprint $table) => $table->dropColumn('default_price_matrix_id'));
        Schema::table('product_options', static fn (Blueprint $table) => $table->dropColumn('price_matrix_id'));
        Schema::table('customer_group_prices', static function (Blueprint $table): void {
            $table->dropColumn('price_matrix_id');
            $table->bigInteger('price_minor')->nullable(false)->change();
        });

        DB::statement('ALTER TABLE products ADD CONSTRAINT ck_products_pricing_strategy CHECK ('.self::STRATEGY_CHECK.')');
        DB::statement('ALTER TABLE products ADD CONSTRAINT ck_products_strategy_type CHECK ('.self::STRATEGY_TYPE_CHECK.')');
        DB::statement('ALTER TABLE price_change_items ADD CONSTRAINT ck_price_change_items_target CHECK ('.self::TARGET_CHECK.')');
    }

    /**
     * The permission rows of the removed screen and everything that granted them.
     */
    private function removePermissions(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $ids = DB::table('permissions')->where('name', 'like', '%:PriceMatrix')->orWhere('name', 'like', '%:PriceMatrixCell')->pluck('id');

        foreach (['role_has_permissions', 'model_has_permissions'] as $pivot) {
            if (Schema::hasTable($pivot)) {
                DB::table($pivot)->whereIn('permission_id', $ids)->delete();
            }
        }

        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
